<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Field errors: ['field' => ['message', ...]]. */
final class ValidationException extends HttpException
{
    public function __construct(array $errors, string $message = 'Data tidak valid.', string $code = 'validation_failed')
    {
        parent::__construct(422, $message, $code, $errors);
    }

    public static function single(string $field, string $message, string $code = 'validation_failed'): self
    {
        return new self([$field => [$message]], $message, $code);
    }
}
