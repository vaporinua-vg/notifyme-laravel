<?php

namespace NotifyMe\Laravel\Exceptions;

use RuntimeException;

class NotifyMeException extends RuntimeException
{
    /**
     * Defaults matter: the exception is also thrown for configuration and
     * connection problems, where there is no response to report.
     *
     * @var array<string, mixed>
     */
    public array $responseBody = [];

    /** Zero when the request never produced an HTTP response. */
    public int $status = 0;

    /**
     * @param  array<string, mixed>  $body
     */
    public static function fromResponse(int $status, array $body): self
    {
        $message = is_string($body['message'] ?? null)
            ? $body['message']
            : 'NotifyMe API request failed.';

        $exception = new self($message.' (HTTP '.$status.')');
        $exception->status = $status;
        $exception->responseBody = $body;

        return $exception;
    }
}
