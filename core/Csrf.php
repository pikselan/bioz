<?php

declare(strict_types=1);

namespace Bioz\Core;

/** Synchronizer-token CSRF protection bound to the session. */
final class Csrf
{
    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function token(): string
    {
        $token = $this->session->get('_csrf');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->put('_csrf', $token);
        }
        return $token;
    }

    public function verify(Request $request): bool
    {
        $expected = $this->session->get('_csrf');
        $given = $request->input('_token') ?: $request->header('x-csrf-token');
        return is_string($expected) && $expected !== '' && $given !== '' && hash_equals($expected, $given);
    }

    public function rotate(): void
    {
        $this->session->put('_csrf', bin2hex(random_bytes(32)));
    }
}
