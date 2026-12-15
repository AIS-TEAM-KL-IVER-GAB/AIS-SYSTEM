<?php

class Csrf
{
    /**
     * Ensure an active session exists.
     */
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!session_start()) {
                throw new RuntimeException(
                    'Unable to initialize CSRF session.'
                );
            }
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'Unable to initialize CSRF session.'
            );
        }
    }

    /**
     * Validate session key format.
     */
    private static function validateSessionKey(
        string $sessionKey
    ): void {
        if (
            $sessionKey === '' ||
            !preg_match(
                '/\A[a-zA-Z0-9_-]{1,100}\z/',
                $sessionKey
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid CSRF session key.'
            );
        }
    }

    /**
     * Generate or retrieve a CSRF token.
     */
    public static function token(
        string $sessionKey = 'csrf_token'
    ): string {
        self::validateSessionKey($sessionKey);
        self::startSession();

        if (
            !isset($_SESSION[$sessionKey]) ||
            !is_string($_SESSION[$sessionKey]) ||
            !preg_match(
                '/\A[a-f0-9]{64}\z/',
                $_SESSION[$sessionKey]
            )
        ) {
            $_SESSION[$sessionKey] = bin2hex(
                random_bytes(32)
            );
        }

        return $_SESSION[$sessionKey];
    }

    /**
     * Validate submitted CSRF token.
     */
    public static function validate(
        ?string $submittedToken,
        string $sessionKey = 'csrf_token'
    ): bool {
        self::validateSessionKey($sessionKey);
        self::startSession();

        $sessionToken = $_SESSION[$sessionKey] ?? null;

        $validFormat = (
            is_string($submittedToken) &&
            preg_match(
                '/\A[a-f0-9]{64}\z/',
                $submittedToken
            ) === 1
        );

        $validSessionToken = (
            is_string($sessionToken) &&
            preg_match(
                '/\A[a-f0-9]{64}\z/',
                $sessionToken
            ) === 1
        );

        if (!$validFormat || !$validSessionToken) {
            error_log(
                'CSRF DIAGNOSTIC: ' . json_encode([
                    'session_key' => $sessionKey,
                    'submitted_token_valid_format' => $validFormat,
                    'session_token_exists' => $validSessionToken,
                    'tokens_match' => false
                ])
            );

            return false;
        }

        $matches = hash_equals(
            $sessionToken,
            $submittedToken
        );

        error_log(
            'CSRF DIAGNOSTIC: ' . json_encode([
                'session_key' => $sessionKey,
                'submitted_token_valid_format' => true,
                'session_token_exists' => true,
                'tokens_match' => $matches
            ])
        );

        return $matches;
    }

    /**
     * Generate a new CSRF token.
     */
    public static function rotate(
        string $sessionKey = 'csrf_token'
    ): string {
        self::validateSessionKey($sessionKey);
        self::startSession();

        $_SESSION[$sessionKey] = bin2hex(
            random_bytes(32)
        );

        return $_SESSION[$sessionKey];
    }
}
