<?php

namespace NotifyMe\Laravel;

class PendingEvent
{
    protected string $title = '';

    protected string $message = '';

    protected string $priority = 'normal';

    /** @var array<string, mixed>|null */
    protected ?array $data = null;

    protected ?string $idempotencyKey = null;

    public function __construct(
        protected Client $client,
        protected string $event,
    ) {}

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function message(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function priority(string $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function data(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Make this event replay-safe. Pass the identifier the source system
     * already has — an order id, a webhook id — and NotifyMe will collapse
     * repeated deliveries of it into one notification.
     */
    public function idempotencyKey(string $key): static
    {
        $this->idempotencyKey = $key;

        return $this;
    }

    /**
     * @return array{success: bool, event_id: string, push_status?: string, replayed?: bool}
     */
    public function send(): array
    {
        $payload = [
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'priority' => $this->priority,
        ];

        if ($this->data !== null) {
            $payload['data'] = $this->data;
        }

        return $this->client->send($payload, $this->idempotencyKey);
    }
}
