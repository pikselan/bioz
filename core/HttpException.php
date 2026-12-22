<?php

declare(strict_types=1);

namespace Bioz\Core;

use RuntimeException;

/** An error that maps directly to an HTTP status (and API error code). */
class HttpException extends RuntimeException
{
    /** @var int */
    private $status;
    /** @var string */
    private $errorCode;
    /** @var array */
    private $errors;
    /** @var array */
    private $headers;

    public function __construct(int $status, string $message = '', string $errorCode = '', array $errors = [], array $headers = [])
    {
        parent::__construct($message === '' ? self::defaultMessage($status) : $message, $status);
        $this->status = $status;
        $this->errorCode = $errorCode === '' ? self::defaultCode($status) : $errorCode;
        $this->errors = $errors;
        $this->headers = $headers;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public static function defaultMessage(int $status): string
    {
        $messages = [
            400 => 'Permintaan tidak valid.',
            401 => 'Autentikasi diperlukan.',
            403 => 'Anda tidak memiliki akses.',
            404 => 'Halaman tidak ditemukan.',
            405 => 'Metode tidak diizinkan.',
            409 => 'Terjadi konflik data.',
            410 => 'Konten sudah tidak tersedia.',
            413 => 'Data terlalu besar.',
            419 => 'Sesi kedaluwarsa, muat ulang halaman lalu coba lagi.',
            422 => 'Data tidak valid.',
            429 => 'Terlalu banyak permintaan, coba lagi nanti.',
        ];
        return $messages[$status] ?? 'Terjadi kesalahan pada server.';
    }

    public static function defaultCode(int $status): string
    {
        $codes = [
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            409 => 'conflict',
            410 => 'gone',
            413 => 'payload_too_large',
            419 => 'csrf_mismatch',
            422 => 'validation_failed',
            429 => 'rate_limited',
        ];
        return $codes[$status] ?? 'server_error';
    }
}
