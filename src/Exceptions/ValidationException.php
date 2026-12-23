<?php

namespace Asciito\Facturama\Exceptions;

use Asciito\Facturama\Transport\Response;

/**
 * Facturama refused what was sent: a 4xx, or the 500 it answers when the
 * body misses fields. It is the caller's mistake and is never retried.
 */
final class ValidationException extends FacturamaException
{
    /**
     * @param  array<string, list<string>>  $errors  The ModelState messages by field.
     */
    public function __construct(
        string $message,
        ?int $status = null,
        ?string $body = null,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, $status, $body);
    }

    /**
     * The message is the one Facturama wrote, alone or in its field. An
     * answer without one stays in $body only: whole, it can carry fiscal
     * data, and a message ends up in logs and on screens.
     */
    public static function fromResponse(Response $response): self
    {
        $answer = $response->json();
        $data = is_array($answer) ? $answer : [];
        $message = $response->serverError() ? ($data['ExceptionMessage'] ?? null) : ($data['Message'] ?? $answer);

        return new self(
            is_string($message) && $message !== '' ? $message : "Facturama refused the request with a {$response->status()}.",
            $response->status(),
            $response->body(),
            self::fieldErrors($data['ModelState'] ?? []),
        );
    }

    /**
     * @return array<string, list<string>>
     */
    private static function fieldErrors(mixed $modelState): array
    {
        $errors = [];

        foreach (is_array($modelState) ? $modelState : [] as $field => $messages) {
            $errors[(string) $field] = array_values(array_map(strval(...), (array) $messages));
        }

        return $errors;
    }
}
