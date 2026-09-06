<?php

namespace NotifyMe\Laravel\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use NotifyMe\Laravel\Exceptions\NotifyMeException;
use NotifyMe\Laravel\Facades\NotifyMe;

class ClientTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function accepted(array $overrides = []): array
    {
        return array_merge([
            'success' => true,
            'event_id' => '0199e0d0-0000-7000-8000-000000000000',
            'push_status' => 'queued',
            'replayed' => false,
        ], $overrides);
    }

    public function test_it_sends_credentials_and_payload_to_the_events_endpoint(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        $result = NotifyMe::event('order.created')
            ->title('New order')
            ->message('Order #1234 received')
            ->priority('high')
            ->data(['order_id' => 1234])
            ->send();

        $this->assertTrue($result['success']);
        $this->assertSame('queued', $result['push_status']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://notifyme.test/api/v1/events'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer nm_testkey')
                && $request->hasHeader('X-NotifyMe-Secret', 'nms_testsecret')
                && $request['event'] === 'order.created'
                && $request['title'] === 'New order'
                && $request['message'] === 'Order #1234 received'
                && $request['priority'] === 'high'
                && $request['data'] === ['order_id' => 1234];
        });
    }

    public function test_priority_defaults_to_normal_and_data_is_omitted_when_unset(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        NotifyMe::event('ping')->title('Ping')->message('Pong')->send();

        Http::assertSent(function (Request $request): bool {
            return $request['priority'] === 'normal'
                && ! array_key_exists('data', (array) $request->data());
        });
    }

    public function test_idempotency_key_is_forwarded_as_a_header(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        NotifyMe::event('order.created')
            ->title('New order')
            ->message('Order #1234')
            ->idempotencyKey('shopify-order-1234')
            ->send();

        Http::assertSent(
            fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'shopify-order-1234')
        );
    }

    public function test_no_idempotency_header_is_sent_when_none_was_set(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        NotifyMe::event('ping')->title('Ping')->message('Pong')->send();

        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Idempotency-Key'));
    }

    public function test_a_replayed_event_is_reported_back_to_the_caller(): void
    {
        Http::fake(['*' => Http::response($this->accepted(['replayed' => true]), 200)]);

        $result = NotifyMe::event('order.created')
            ->title('New order')
            ->message('Order #1234')
            ->idempotencyKey('shopify-order-1234')
            ->send();

        $this->assertTrue($result['replayed']);
    }

    public function test_bad_credentials_fail_immediately_without_retrying(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Invalid API credentials.'], 401)]);

        try {
            NotifyMe::event('ping')->title('Ping')->message('Pong')->send();
            $this->fail('Expected a NotifyMeException.');
        } catch (NotifyMeException $exception) {
            $this->assertSame(401, $exception->status);
            $this->assertStringContainsString('Invalid API credentials.', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_validation_errors_are_not_retried(): void
    {
        Http::fake(['*' => Http::response(['message' => 'The given data was invalid.'], 422)]);

        $this->expectException(NotifyMeException::class);

        try {
            NotifyMe::event('ping')->title('')->message('')->send();
        } finally {
            Http::assertSentCount(1);
        }
    }

    public function test_a_server_error_is_retried_and_can_succeed(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['message' => 'Server Error'], 500)
                ->push($this->accepted(), 202),
        ]);

        $result = NotifyMe::event('ping')->title('Ping')->message('Pong')->send();

        $this->assertTrue($result['success']);
        Http::assertSentCount(2);
    }

    public function test_throttling_is_retried_and_surfaces_once_attempts_run_out(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Too Many Attempts.'], 429)]);

        try {
            NotifyMe::event('ping')->title('Ping')->message('Pong')->send();
            $this->fail('Expected a NotifyMeException.');
        } catch (NotifyMeException $exception) {
            $this->assertSame(429, $exception->status);
        }

        Http::assertSentCount(3);
    }

    public function test_image_and_section_helpers_build_the_payload_the_app_reads(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        NotifyMe::event('order.paid')
            ->title('Order paid')
            ->message('Order #10492')
            ->image('https://cdn.shop.test/hero.jpg')
            ->section('Customer', [
                ['label' => 'Name', 'value' => 'Alex'],
            ], 'person.fill')
            ->section('Order', [
                ['label' => 'Tee', 'value' => 'Heavyweight tee', 'image' => 'https://cdn.shop.test/tee.jpg'],
            ], 'bag.fill', [
                'https://cdn.shop.test/tee.jpg',
                'https://cdn.shop.test/shoes.jpg',
            ])
            ->send();

        Http::assertSent(function (Request $request): bool {
            return $request['data']['image'] === 'https://cdn.shop.test/hero.jpg'
                && $request['data']['sections'][0]['title'] === 'Customer'
                && $request['data']['sections'][0]['icon'] === 'person.fill'
                && $request['data']['sections'][1]['images'] === [
                    'https://cdn.shop.test/tee.jpg',
                    'https://cdn.shop.test/shoes.jpg',
                ]
                && $request['data']['sections'][1]['fields'][0]['image'] === 'https://cdn.shop.test/tee.jpg';
        });
    }

    public function test_a_plain_array_can_be_sent_directly(): void
    {
        Http::fake(['*' => Http::response($this->accepted(), 202)]);

        NotifyMe::send([
            'event' => 'order.created',
            'title' => 'New order',
            'message' => 'Order #1234',
        ], 'webhook-99');

        Http::assertSent(function (Request $request): bool {
            return $request['event'] === 'order.created'
                && $request->hasHeader('Idempotency-Key', 'webhook-99');
        });
    }

    public function test_missing_configuration_fails_before_any_request(): void
    {
        config(['notifyme.api_secret' => '']);
        Http::fake();

        $this->expectException(NotifyMeException::class);
        $this->expectExceptionMessage('NotifyMe is not configured.');

        try {
            $this->app->forgetInstance(\NotifyMe\Laravel\Client::class);
            NotifyMe::event('ping')->title('Ping')->message('Pong')->send();
        } finally {
            Http::assertNothingSent();
        }
    }
}
