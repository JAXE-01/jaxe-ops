<?php
if (PHP_SAPI !== 'cli') { exit(2); }
session_save_path(sys_get_temp_dir());
session_start();
define('BASE_URL', '');
define('SESSION_COOKIE_SECURE', false);
class Database {
    public static PDO $db;
    public static function getConnection(): PDO { return self::$db; }
}
class TenantContext {
    public static function clear(): void {}
    public static function resolveForUser(array $user): void {}
}
class UserRoles {
    public static function extractRoles(array $user): array { return [$user['role']]; }
}
require dirname(__DIR__) . '/app/helpers/RememberLogin.php';
$db = Database::$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->sqliteCreateFunction('UTC_TIMESTAMP', static fn() => gmdate('Y-m-d H:i:s'));
$db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY,nom TEXT,email TEXT,role TEXT,password TEXT,statut TEXT);
    CREATE TABLE auth_remember_tokens (selector TEXT PRIMARY KEY,user_id INT,token_hash TEXT,password_fingerprint TEXT,expires_at TEXT)');
$user = ['id'=>1,'nom'=>'Test','email'=>'test@example.test','role'=>'Admin','password'=>password_hash('test-password',PASSWORD_DEFAULT),'statut'=>'Actif'];
$db->prepare('INSERT INTO users VALUES (?,?,?,?,?,?)')->execute(array_values($user));
$selector = str_repeat('a', 32);
$secret = str_repeat('b', 64);
$fixture = static function (int $expires) use ($db, $selector, $secret, $user): void {
    $_SESSION = [];
    $_COOKIE['jaxe_remember'] = "$selector:$secret";
    $db->prepare('INSERT OR REPLACE INTO auth_remember_tokens VALUES (?,?,?,?,?)')->execute([
        $selector,1,hash('sha256',$secret),hash('sha256',$user['password']),gmdate('Y-m-d H:i:s',$expires),
    ]);
};
$check = static function (bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
};
$fixture(time()+86400);
RememberLogin::restore();
$check((int)($_SESSION['user']['id']??0)===1,'Restore session');
RememberLogin::forget();
$check((int)$db->query('SELECT COUNT(*) FROM auth_remember_tokens')->fetchColumn()===0,'Logout revokes token');
$fixture(time()-10);
RememberLogin::restore();
$check(empty($_SESSION['user']),'Expired token rejected');
$fixture(time()+86400);
$_COOKIE['jaxe_remember']="$selector:" . str_repeat('c',64);
RememberLogin::restore();
$check(empty($_SESSION['user']),'Forged token rejected');
$fixture(time()+86400);
$db->exec("UPDATE users SET password='changed'");
RememberLogin::restore();
$check(empty($_SESSION['user']),'Password change invalidates token');
$db->prepare('UPDATE users SET password=?,statut=?')->execute([$user['password'],'Suspendu']);
$fixture(time()+86400);
RememberLogin::restore();
$check(empty($_SESSION['user']),'Suspended account rejected');
RememberLogin::issue($user);
$check((int)$db->query('SELECT COUNT(*) FROM auth_remember_tokens')->fetchColumn()===1,'Persistent grant issued');
$expiry = strtotime($db->query('SELECT expires_at FROM auth_remember_tokens')->fetchColumn() . ' UTC');
$check(abs($expiry-time()-90*86400)<5,'90 day duration');
echo "OK: persistent login, expiry, forged token, password change, suspended account and logout.\n";
