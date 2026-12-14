<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

class Database {
    public static $pdo;
    public static function getConnection() { return self::$pdo; }
}
class TenantGuard {
    public static function tenantId() { return 1; }
}
class ModuleRegistry {
    public static function get($key) {
        if ($key !== 'user') return null;
        return ['table'=>'users','primaryKey'=>'id','titleField'=>'nom','listFields'=>[],'formFields'=>[]];
    }
    public static function roleOptions() { return ['Admin'=>'Admin','CC'=>'CC','CM'=>'CM']; }
}
require dirname(__DIR__) . '/app/core/Model.php';
require dirname(__DIR__) . '/app/core/CrudModel.php';
require dirname(__DIR__) . '/app/models/ManagedUserModel.php';

$pdo = Database::$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,nom TEXT,email TEXT,role TEXT,secondary_roles TEXT,statut TEXT,password TEXT);
    CREATE TABLE tenant_memberships(tenant_id INTEGER,user_id INTEGER,membership_role TEXT,status TEXT,joined_at TEXT);
    CREATE TABLE dolibarr_user_mappings(dolibarr_user_id INTEGER PRIMARY KEY,local_user_id INTEGER,remote_name TEXT);
    INSERT INTO users VALUES(1,"Owner","owner@example.test","Admin","","Actif","hash-1"),(2,"Member","member@example.test","CC","","Actif","hash-2"),(3,"Shared","shared@example.test","CM","","Actif","hash-3");
    INSERT INTO tenant_memberships VALUES(1,1,"Owner","Actif","2026-01-01"),(1,2,"Member","Actif","2026-01-01"),(1,3,"Member","Actif","2026-01-01"),(2,3,"Member","Actif","2026-01-01");
    INSERT INTO dolibarr_user_mappings VALUES(91,3,"Dolibarr Shared");');
$_SESSION['user'] = ['id'=>1];
$model = new ManagedUserModel();
$checks = 0;
$check = static function ($condition, $message) use (&$checks) {
    $checks++;
    if (!$condition) throw new RuntimeException($message);
};
$rejects = static function (callable $action) {
    try { $action(); } catch (RuntimeException $exception) { return true; }
    return false;
};

$check($model->bulkUpdateByIds([2], 'id', ['role'=>'CM'], 1) === 1, 'Single-tenant bulk role update failed');
$check($pdo->query('SELECT role FROM users WHERE id=2')->fetchColumn() === 'CM', 'Role update not stored');
$check($rejects(static function () use ($model) { $model->update(3, ['role'=>'Admin']); }), 'Shared account individual edit was not blocked');
$check($rejects(static function () use ($model) { $model->bulkUpdateByIds([2,3], 'id', ['statut'=>'Inactif'], 1); }), 'Shared account bulk edit was not blocked');
$check($pdo->query('SELECT statut FROM users WHERE id=2')->fetchColumn() === 'Actif', 'Rejected bulk edit partially changed another user');
$check($rejects(static function () use ($model) { $model->update(1, ['role'=>'CC']); }), 'Owner role edit was not blocked');
$check($rejects(static function () use ($model) { $model->bulkUpdateByIds([1], 'id', ['statut'=>'Inactif']); }), 'Owner bulk edit was not blocked');
$mapping = $pdo->query('SELECT local_user_id,remote_name FROM dolibarr_user_mappings WHERE dolibarr_user_id=91')->fetch(PDO::FETCH_ASSOC);
$check((int)$mapping['local_user_id'] === 3 && $mapping['remote_name'] === 'Dolibarr Shared', 'Dolibarr mapping changed');
$check((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 3, 'Global user record was deleted');

echo "OK: $checks isolated user-scope checks (SQLite memory DB; no application records).\n";
