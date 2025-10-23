<?php

class Auth
{
    public static function check(): bool
    {
        return !empty($_SESSION['admin_user']);
    }

    public static function user(): ?array
    {
        return $_SESSION['admin_user'] ?? null;
    }

    public static function attempt(string $email, string $password): bool
    {
        $user = Database::fetch('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1', [$email]);
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['admin_user'] = [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            return true;
        }
        return false;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_user']);
    }

    public static function requireAdmin(): void
    {
        if (!self::check()) {
            redirect(base_url('../admin/login.php'));
        }
    }

    public static function id(): ?int
    {
        return isset($_SESSION['admin_user']['id']) ? (int)$_SESSION['admin_user']['id'] : null;
    }

    public static function hasRole(string $role): bool
    {
        $user = self::user();
        if (!$user) return false;
        return isset($user['role']) && strtolower((string)$user['role']) === strtolower($role);
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            redirect(base_url('../admin/login.php'));
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (!self::hasRole($role)) {
            abort(403, 'Forbidden');
        }
    }
}
