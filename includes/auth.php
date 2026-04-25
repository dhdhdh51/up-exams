<?php
/**
 * Authentication & Session Management
 */

class Auth {

    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
        self::regenerateIfNeeded();
    }

    /** Regenerate session ID periodically */
    private static function regenerateIfNeeded(): void {
        if (!isset($_SESSION['_last_regen'])) {
            $_SESSION['_last_regen'] = time();
        } elseif (time() - $_SESSION['_last_regen'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_last_regen'] = time();
        }
    }

    /** Check if user is logged in */
    public static function check(): bool {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }

    /** Get current user ID */
    public static function id(): ?int {
        return $_SESSION['user_id'] ?? null;
    }

    /** Get current user data (cached) */
    public static function user(): ?array {
        if (!self::check()) return null;
        if (!isset($_SESSION['_user_cache'])) {
            $_SESSION['_user_cache'] = DB::queryOne(
                "SELECT id,name,email,avatar,role,status,premium,premium_expiry,lang_pref,dark_mode,email_verified FROM users WHERE id=?",
                [self::id()]
            );
        }
        return $_SESSION['_user_cache'];
    }

    /** Refresh cached user */
    public static function refreshUser(): void {
        unset($_SESSION['_user_cache']);
    }

    /** Check if admin */
    public static function isAdmin(): bool {
        $u = self::user();
        return $u && $u['role'] === 'admin';
    }

    /** Check if premium */
    public static function isPremium(): bool {
        $u = self::user();
        if (!$u) return false;
        if ($u['premium'] && ($u['premium_expiry'] === null || $u['premium_expiry'] >= date('Y-m-d'))) return true;
        if ($u['role'] === 'admin') return true;
        return false;
    }

    /** Require auth — redirect to login if not */
    public static function requireAuth(string $redirect = ''): void {
        if (!self::check()) {
            $back = $redirect ?: APP_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '');
            header('Location: ' . $back);
            exit;
        }
        $u = self::user();
        if ($u && $u['status'] === 'suspended') {
            self::logout();
            header('Location: ' . APP_URL . '/login.php?err=suspended');
            exit;
        }
    }

    /** Require admin */
    public static function requireAdmin(): void {
        self::requireAuth();
        if (!self::isAdmin()) {
            header('Location: ' . APP_URL . '/dashboard.php');
            exit;
        }
    }

    /** Login a user */
    public static function login(array $user): void {
        session_regenerate_id(true);
        $_SESSION['user_id']     = $user['id'];
        $_SESSION['_last_regen'] = time();
        unset($_SESSION['_user_cache']);
        DB::execute("UPDATE users SET last_login=NOW() WHERE id=?", [$user['id']]);
    }

    /** Logout */
    public static function logout(): void {
        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    /** Attempt email/password login. Returns user array or error string. */
    public static function attempt(string $email, string $password): array|string {
        $user = DB::queryOne(
            "SELECT * FROM users WHERE email=? AND role != 'admin' LIMIT 1",
            [strtolower(trim($email))]
        );
        if (!$user) return 'Email not found.';
        if (!$user['password']) return 'This account uses Google login.';
        if (!password_verify($password, $user['password'])) return 'Incorrect password.';
        if ($user['status'] === 'suspended') return 'Your account is suspended.';
        if (ENABLE_EMAIL_VERIFY && !$user['email_verified']) return 'Please verify your email first.';
        return $user;
    }

    /** Attempt admin login */
    public static function attemptAdmin(string $email, string $password): array|string {
        $user = DB::queryOne(
            "SELECT * FROM users WHERE email=? AND role='admin' LIMIT 1",
            [strtolower(trim($email))]
        );
        if (!$user) return 'Invalid credentials.';
        if (!password_verify($password, $user['password'])) return 'Invalid credentials.';
        if ($user['status'] !== 'active') return 'Account inactive.';
        return $user;
    }

    /** Register a new user. Returns user ID or error string. */
    public static function register(string $name, string $email, string $password): int|string {
        $email = strtolower(trim($email));
        if (DB::scalar("SELECT id FROM users WHERE email=?", [$email])) {
            return 'Email already registered.';
        }
        $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $status = ENABLE_EMAIL_VERIFY ? 'pending' : 'active';
        $verified = ENABLE_EMAIL_VERIFY ? 0 : 1;
        $id = DB::insert(
            "INSERT INTO users (name,email,password,status,email_verified) VALUES (?,?,?,?,?)",
            [trim($name), $email, $hash, $status, $verified]
        );
        return $id;
    }

    /** Handle Google OAuth token and return/create user */
    public static function googleLogin(array $payload): array|string {
        $googleId = $payload['sub']   ?? '';
        $email    = $payload['email'] ?? '';
        $name     = $payload['name']  ?? 'User';
        $avatar   = $payload['picture'] ?? null;

        if (!$googleId || !$email) return 'Invalid Google token payload.';

        $user = DB::queryOne("SELECT * FROM users WHERE google_id=? OR email=? LIMIT 1", [$googleId, $email]);
        if ($user) {
            if ($user['status'] === 'suspended') return 'Your account is suspended.';
            if (!$user['google_id']) {
                DB::execute("UPDATE users SET google_id=?,avatar=?,email_verified=1,status='active' WHERE id=?",
                    [$googleId, $avatar, $user['id']]);
            }
            return $user;
        }

        $id = DB::insert(
            "INSERT INTO users (name,email,google_id,avatar,status,email_verified) VALUES (?,?,?,?,'active',1)",
            [$name, $email, $googleId, $avatar]
        );
        return DB::queryOne("SELECT * FROM users WHERE id=?", [$id]);
    }

    /** Generate a secure token for password reset / email verify */
    public static function generateToken(): string {
        return bin2hex(random_bytes(32));
    }
}
