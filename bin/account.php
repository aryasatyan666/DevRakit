<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
if (PHP_SAPI !== 'cli') exit(1);
$action=$argv[1]??'';
if ($action==='setup-code') {
    if (admin()) { fwrite(STDERR,"Admin already exists. Setup locked.\n"); exit(1); }
    echo setupCode().PHP_EOL; exit;
}
if ($action==='reset-password') {
    if (!admin()) { fwrite(STDERR,"Run initial setup first.\n"); exit(1); }
    $password=bin2hex(random_bytes(16));
    query('UPDATE admin SET password_hash=?,auth_version=auth_version+1 WHERE id=1',[password_hash($password,PASSWORD_DEFAULT)]);
    query('DELETE FROM login_attempts');
    echo "Temporary password: ".$password.PHP_EOL."Change it in Settings after login.\n"; exit;
}
fwrite(STDERR,"Usage: php account.php setup-code | reset-password\n"); exit(1);
