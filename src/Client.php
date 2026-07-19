<?php

namespace NotifyMe\Laravel;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use NotifyMe\Laravel\Exceptions\NotifyMeException;

class Client
{
    public function __construct(
        protected string $baseUrl,
        protected string $apiKey,
        protected string $apiSecret,
        protected int $timeout = 10,
    ) {}

    public function event(string $name): PendingEvent
    {
        return new PendingEvent($this, $name);
    }

    /**
     * @param  array{event: string, title: string, message: string, priority?: string, data?: array<string, mixed>}  $payload
     * @return array{success: bool, event_id: string}
     */
    public function send(array $payload): array
    {
        $this->assertConfigured();

        $response = $this->http()->post('/api/v1/events', $payload);

        if ($response->failed()) {
            throw NotifyMeException::fromResponse(
                status: $response->status(),
                body: $response->json() ?? ['message' => $response->body()],
            );
        }

        /** @var array{success: bool, event_id: string} */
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
            ]);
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
