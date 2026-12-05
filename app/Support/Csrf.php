<?php

class Csrf
{
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function token(string $sessionKey = 'csrf_token'): string
    {
        self::startSession();

        if (
            !isset($_SESSION[$sessionKey]) ||
            !is_string($_SESSION[$sessionKey]) ||
            $_SESSION[$sessionKey] === ''
        ) {
            $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$sessionKey];
    }

    public static function validate(
        ?string $submittedToken,
        string $sessionKey = 'csrf_token'
    ): bool {
        self::startSession();

        if (
            $submittedToken === null ||
            $submittedToken === '' ||
            !isset($_SESSION[$sessionKey]) ||
            !is_string($_SESSION[$sessionKey])
        ) {
            return false;
        }

        return hash_equals(
            $_SESSION[$sessionKey],
            $submittedToken
        );
    }

    public static function rotate(string $sessionKey = 'csrf_token'): string
    {
        self::startSession();

        $_SESSION[$sessionKey] = bin2hex(random_bytes(32));

        return $_SESSION[$sessionKey];
    }
}
