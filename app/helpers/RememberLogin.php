<?php
class RememberLogin {
    private const COOKIE = 'jaxe_remember';
    private const DAYS = 90;

    public static function establishSession(array $user): void {
        session_regenerate_id(true);
        unset($_SESSION['workspace_mode'], $_SESSION['_csrf_token']);
        TenantContext::clear();
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
            'secondary_roles' => $user['secondary_roles'] ?? '',
            'roles' => UserRoles::extractRoles($user),
        ];
        TenantContext::resolveForUser($_SESSION['user']);
    }

    public static function issue(array $user): void {
        self::forget();
        $selector = bin2hex(random_bytes(16));
        $secret = bin2hex(random_bytes(32));
        $expires = time() + self::DAYS * 86400;
        $db = Database::getConnection();
        $db->exec('DELETE FROM auth_remember_tokens WHERE expires_at <= UTC_TIMESTAMP()');
        $stmt = $db->prepare('INSERT INTO auth_remember_tokens
            (selector,user_id,token_hash,password_fingerprint,expires_at) VALUES (?,?,?,?,?)');
        $stmt->execute([
            $selector, $user['id'], hash('sha256', $secret), hash('sha256', $user['password']),
            gmdate('Y-m-d H:i:s', $expires),
        ]);
        self::cookie($selector . ':' . $secret, $expires);
    }

    public static function restore(): void {
        if (!empty($_SESSION['user']) || !isset($_COOKIE[self::COOKIE])) {
            return;
        }
        $value = $_COOKIE[self::COOKIE];
        if (!is_string($value) || !preg_match('/^([a-f0-9]{32}):([a-f0-9]{64})$/D', $value, $parts)) {
            self::cookie('', time() - 3600);
            return;
        }
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT u.*, t.token_hash, t.password_fingerprint
            FROM auth_remember_tokens t JOIN users u ON u.id=t.user_id
            WHERE t.selector=? AND t.expires_at>UTC_TIMESTAMP()');
        $stmt->execute([$parts[1]]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || $user['statut'] !== 'Actif'
            || !hash_equals($user['token_hash'], hash('sha256', $parts[2]))
            || !hash_equals($user['password_fingerprint'], hash('sha256', $user['password']))) {
            self::forget();
            return;
        }
        self::establishSession($user);
    }

    public static function forget(): void {
        $value = $_COOKIE[self::COOKIE] ?? '';
        if (is_string($value) && preg_match('/^([a-f0-9]{32}):[a-f0-9]{64}$/D', $value, $parts)) {
            $stmt = Database::getConnection()->prepare('DELETE FROM auth_remember_tokens WHERE selector=?');
            $stmt->execute([$parts[1]]);
        }
        self::cookie('', time() - 3600);
        unset($_COOKIE[self::COOKIE]);
    }

    private static function cookie(string $value, int $expires): void {
        setcookie(self::COOKIE, $value, [
            'expires' => $expires,
            'path' => BASE_URL === '' ? '/' : rtrim(BASE_URL, '/') . '/',
            'secure' => SESSION_COOKIE_SECURE || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
