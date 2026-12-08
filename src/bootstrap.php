<?php
declare(strict_types=1);

function db(): PDO {
    static $db;
    if ($db instanceof PDO) return $db;
    $dir = getenv('DATA_DIR') ?: dirname(__DIR__) . '/data';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Cannot create data directory.');
    $db = new PDO('sqlite:' . $dir . '/devrakit.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    $db->exec("CREATE TABLE IF NOT EXISTS admin (
        id INTEGER PRIMARY KEY CHECK(id=1), username TEXT NOT NULL, password_hash TEXT NOT NULL,
        theme TEXT NOT NULL DEFAULT 'dark' CHECK(theme IN ('dark','light')), auth_version INTEGER NOT NULL DEFAULT 1
    );
    CREATE TABLE IF NOT EXISTS config (key TEXT PRIMARY KEY, value TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS projects (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS phases (
        id INTEGER PRIMARY KEY, project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE, name TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS tasks (
        id INTEGER PRIMARY KEY, phase_id INTEGER NOT NULL REFERENCES phases(id) ON DELETE CASCADE, name TEXT NOT NULL,
        done INTEGER NOT NULL DEFAULT 0 CHECK(done IN (0,1))
    );
    CREATE TABLE IF NOT EXISTS login_attempts (ip TEXT PRIMARY KEY, attempts INTEGER NOT NULL, expires INTEGER NOT NULL);");
    return $db;
}
function query(string $sql, array $args = []): PDOStatement {
    $stmt = db()->prepare($sql); $stmt->execute($args); return $stmt;
}
function one(string $sql, array $args = []): ?array {
    $r = query($sql, $args)->fetch(); return $r === false ? null : $r;
}
function all(string $sql, array $args = []): array { return query($sql, $args)->fetchAll(); }
function admin(): ?array { return one('SELECT * FROM admin WHERE id=1'); }
function setupCode(): string {
    query("INSERT OR IGNORE INTO config(key,value) VALUES('setup_code',?)", [bin2hex(random_bytes(16))]);
    return one("SELECT value FROM config WHERE key='setup_code'")['value'];
}
function passwordValid(string $p): bool { return strlen($p) >= 12 && strlen($p) <= 72; }
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
