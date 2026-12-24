<?php

declare(strict_types=1);

namespace Bioz\Core;

/** One entry of $_FILES. */
final class UploadedFile
{
    /** @var string */
    private $path;
    /** @var string */
    private $clientName;
    /** @var int */
    private $error;
    /** @var int */
    private $size;
    /** @var bool synthetic uploads (tests) skip is_uploaded_file() */
    private $synthetic;

    public function __construct(string $path, string $clientName, int $error = UPLOAD_ERR_OK, int $size = -1, bool $synthetic = false)
    {
        $this->path = $path;
        $this->clientName = $clientName;
        $this->error = $error;
        $this->size = $size >= 0 ? $size : (is_file($path) ? (int) filesize($path) : 0);
        $this->synthetic = $synthetic;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->clientName, PATHINFO_EXTENSION));
    }

    public function error(): int
    {
        return $this->error;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function isPresent(): bool
    {
        return $this->error !== UPLOAD_ERR_NO_FILE && $this->path !== '';
    }

    public function isValid(): bool
    {
        return $this->error === UPLOAD_ERR_OK
            && is_file($this->path)
            && ($this->synthetic || is_uploaded_file($this->path));
    }
}
