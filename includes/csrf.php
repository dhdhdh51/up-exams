<?php
/**
 * CSRF Protection
 */

class CSRF {
    private static string $key = '_csrf_token';

    public static function token(): string {
        if (empty($_SESSION[self::$key])) {
            $_SESSION[self::$key] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::$key];
    }

    public static function field(): string {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    public static function verify(string $token = ''): bool {
        $token = $token ?: ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!$token || !isset($_SESSION[self::$key])) return false;
        return hash_equals($_SESSION[self::$key], $token);
    }

    public static function requireValid(): void {
        if (!self::verify()) {
            if (self::isAjax()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
                exit;
            }
            http_response_code(403);
            die('CSRF token mismatch. Please go back and try again.');
        }
    }

    private static function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
