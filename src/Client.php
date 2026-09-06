<?php

namespace NotifyMe\Laravel;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use NotifyMe\Laravel\Exceptions\NotifyMeException;

class Client
{
    public function __construct(
        protected string $baseUrl,
        protected string $apiKey,
        protected string $apiSecret,
        protected int $timeout = 10,
        protected int $retries = 3,
        protected int $retryDelay = 200,
    ) {}

    public function event(string $name): PendingEvent
    {
        return new PendingEvent($this, $name);
    }

    /**
     * @param  array{event: string, title: string, message: string, priority?: string, data?: array<string, mixed>}  $payload
     * @param  string|null  $idempotencyKey  Reuse the source system's event id so a
     *                                       replayed webhook resolves to the same
     *                                       notification instead of a second push.
     * @return array{success: bool, event_id: string, push_status?: string, replayed?: bool}
     */
    public function send(array $payload, ?string $idempotencyKey = null): array
    {
        $this->assertConfigured();

        $request = $this->http();

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $request = $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        try {
            $response = $request->post('/api/v1/events', $payload);
        } catch (RequestException $exception) {
            // Retries were exhausted on a transient status.
            throw $this->failure($exception->response);
        } catch (ConnectionException $exception) {
            throw new NotifyMeException(
                'Could not reach NotifyMe: '.$exception->getMessage(),
                previous: $exception,
            );
        }

        if ($response->failed()) {
            throw $this->failure($response);
        }

        /** @var array{success: bool, event_id: string, push_status?: string, replayed?: bool} */
        return $response->json();
    }

    public function client(): self
    {
        return $this;
    }

    protected function http(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->timeout($this->timeout)
            ->acceptJson()
            ->asJson()
            ->withToken($this->apiKey)
            ->withHeaders([
                'X-NotifyMe-Secret' => $this->apiSecret,
            ])
            ->retry(
                times: max(1, $this->retries),
                sleepMilliseconds: $this->retryDelay,
                when: $this->shouldRetry(),
            );
    }

    /**
     * Retry only what a retry can fix. Rejected credentials and failed
     * validation will fail identically next time, so returning that error
     * immediately is more useful than delaying it.
     */
    protected function shouldRetry(): callable
    {
        return static function (\Throwable $exception): bool {
            if ($exception instanceof ConnectionException) {
                return true;
            }

            $response = $exception instanceof RequestException
                ? $exception->response
                : null;

            if (! $response instanceof Response) {
                return false;
            }

            // 429 covers both the per-key burst limit, which clears in
            // seconds, and the monthly plan allowance, which does not — the
            // latter simply exhausts the attempts and surfaces as an error.
            return $response->status() === 429 || $response->serverError();
        };
    }

    protected function failure(?Response $response): NotifyMeException
    {
        if (! $response instanceof Response) {
            return new NotifyMeException('NotifyMe API request failed with no response.');
        }

        return NotifyMeException::fromResponse(
            status: $response->status(),
            body: $response->json() ?? ['message' => $response->body()],
        );
    }

    protected function assertConfigured(): void
    {
        if ($this->baseUrl === '' || $this->apiKey === '' || $this->apiSecret === '') {
            throw new NotifyMeException(
                'NotifyMe is not configured. Set NOTIFYME_BASE_URL, NOTIFYME_API_KEY and NOTIFYME_API_SECRET.'
            );
        }
    }
}
