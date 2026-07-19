<?php

namespace NotifyMe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use NotifyMe\Laravel\Client;
use NotifyMe\Laravel\PendingEvent;

/**
 * @method static PendingEvent event(string $name)
 * @method static array send(array $payload)
 * @method static Client client()
 *
 * @see Client
 */
class NotifyMe extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
