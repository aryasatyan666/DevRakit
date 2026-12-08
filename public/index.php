<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
ini_set('session.use_strict_mode', '1');
session_name('devrakit_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>getenv('COOKIE_SECURE') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function csrf(): void { echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function hidden(string $name, mixed $value): void { echo '<input type="hidden" name="'.h($name).'" value="'.h($value).'">'; }
function redirect(string $where = '?'): never { header('Location: '.$where, true, 303); exit; }
function post(string $key): string { return is_string($_POST[$key] ?? null) ? $_POST[$key] : ''; }
function number(string $key): int { return max(0,(int)post($key)); }
function requiredText(string $key, int $max): string {
    $v = trim(post($key)); if ($v === '' || strlen($v) > $max) throw new InvalidArgumentException("Isi nama (maksimal $max byte)."); return $v;
}
function authenticate(array $a): void {
    session_regenerate_id(true);
    $_SESSION = ['csrf'=>bin2hex(random_bytes(32)), 'auth'=>(int)$a['auth_version'], 'last_seen'=>time()];
}
function formAction(string $action, array $fields = [], string $class = ''): void {
    echo '<form method="post" class="'.h($class).'">'; csrf(); hidden('action',$action);
    foreach ($fields as $k=>$v) hidden($k,$v);
}
function finishForm(): void { echo '</form>'; }
function icon(string $name): string {
    $paths = [
        'folder'=>'<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10H3z"/><path d="M3 10h18"/>',
        'project'=>'<rect x="3" y="3" width="18" height="18" rx="4"/><path d="m9 9-3 3 3 3m6-6 3 3-3 3"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/>',
        'database'=>'<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/>',
        'edit'=>'<path d="m4 16-1 5 5-1L20 8l-4-4L4 16zm10-10 4 4"/>',
        'trash'=>'<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6m4-6v6"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'more'=>'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'logout'=>'<path d="M10 4H4v16h6m3-12 4 4-4 4m-6-4h14"/>',
        'back'=>'<path d="m14 6-6 6 6 6M8 12h12"/>',
        'moon'=>'<path d="M20 15A9 9 0 0 1 9 4a9 9 0 1 0 11 11Z"/>',
        'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/>',
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??'').'</svg>';
}
$a = admin();
if ($a === null) setupCode();
$logged = $a !== null && ($_SESSION['auth'] ?? null) === (int)$a['auth_version'] && (time() - (int)($_SESSION['last_seen'] ?? 0)) < 1800;
if ($logged) $_SESSION['last_seen'] = time();
else unset($_SESSION['auth'],$_SESSION['last_seen']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    try {
        if (!hash_equals($_SESSION['csrf'], post('csrf'))) throw new InvalidArgumentException('Sesi tidak valid. Muat ulang halaman.');
        if ($action === 'setup' && !$a) {
            if (!hash_equals(setupCode(),post('setup_code'))) throw new InvalidArgumentException('Setup code salah.');
            $username = requiredText('username',64); $p = post('password');
            if (!passwordValid($p) || $p !== post('confirm')) throw new InvalidArgumentException('Password 12–72 byte dan konfirmasi harus sama.');
            query('INSERT INTO admin(id,username,password_hash) VALUES(1,?,?)',[$username,password_hash($p,PASSWORD_DEFAULT)]);
            query("DELETE FROM config WHERE key='setup_code'");
            authenticate(admin()); redirect();
        }
        if ($action === 'login' && $a && !$logged) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            query('DELETE FROM login_attempts WHERE expires <= ?', [time()]);
            $attempt = one('SELECT * FROM login_attempts WHERE ip=?',[$ip]);
            if ($attempt && $attempt['attempts'] >= 5) throw new InvalidArgumentException('Terlalu banyak percobaan. Coba lagi dalam 10 menit.');
            if (hash_equals($a['username'],post('username')) && password_verify(post('password'),$a['password_hash'])) {
                query('DELETE FROM login_attempts WHERE ip=?',[$ip]); authenticate($a); redirect();
            }
            query('INSERT INTO login_attempts(ip,attempts,expires) VALUES(?,1,?) ON CONFLICT(ip) DO UPDATE SET attempts=attempts+1',[$ip,time()+600]);
            throw new InvalidArgumentException('Username atau password salah.');
        }
        if (!$logged) redirect();
        if ($action === 'logout') { $_SESSION=[]; session_destroy(); redirect(); }
        $pid = number('project_id');
        $phase = number('phase_id');
        $task = number('task_id');
        $target = $pid ? '?project='.$pid : '?';
        switch ($action) {
            case 'add_project':
                $desc = trim(post('description')); if (strlen($desc)>1000) throw new InvalidArgumentException('Deskripsi maksimal 1000 byte.');
                query('INSERT INTO projects(name,description) VALUES(?,?)',[requiredText('name',180),$desc]);
                break;
            case 'edit_project':
                $desc = trim(post('description')); if (strlen($desc)>1000) throw new InvalidArgumentException('Deskripsi maksimal 1000 byte.');
                query('UPDATE projects SET name=?,description=? WHERE id=?',[requiredText('name',180),$desc,$pid]); $target='?'; break;
            case 'delete_project': query('DELETE FROM projects WHERE id=?',[$pid]); $target='?'; break;
            case 'add_phase': query('INSERT INTO phases(project_id,name) VALUES(?,?)',[$pid,requiredText('name',180)]); break;
            case 'edit_phase': query('UPDATE phases SET name=? WHERE id=? AND project_id=?',[requiredText('name',180),$phase,$pid]); $target.='#phase-'.$phase; break;
            case 'delete_phase': query('DELETE FROM phases WHERE id=? AND project_id=?',[$phase,$pid]); break;
            case 'add_task':
                query('INSERT INTO tasks(phase_id,name) SELECT id,? FROM phases WHERE id=? AND project_id=?',[requiredText('name',500),$phase,$pid]); $target.='#phase-'.$phase; break;
            case 'toggle_task':
                query('UPDATE tasks SET done=1-done WHERE id=? AND phase_id IN (SELECT id FROM phases WHERE id=? AND project_id=?)',[$task,$phase,$pid]); $target.='#phase-'.$phase; break;
            case 'edit_task':
                query('UPDATE tasks SET name=? WHERE id=? AND phase_id IN (SELECT id FROM phases WHERE id=? AND project_id=?)',[requiredText('name',500),$task,$phase,$pid]); $target.='#phase-'.$phase; break;
            case 'delete_task':
                query('DELETE FROM tasks WHERE id=? AND phase_id IN (SELECT id FROM phases WHERE id=? AND project_id=?)',[$task,$phase,$pid]); $target.='#phase-'.$phase; break;
            case 'theme':
                $theme = post('theme'); if (!in_array($theme,['dark','light'],true)) throw new InvalidArgumentException('Tema tidak valid.');
                query('UPDATE admin SET theme=? WHERE id=1',[$theme]); $target='?settings=1'; break;
            case 'password':
                $p=post('password');
                if (!password_verify(post('current'),$a['password_hash'])) throw new InvalidArgumentException('Password lama salah.');
                if (!passwordValid($p) || $p!==post('confirm')) throw new InvalidArgumentException('Password 12–72 byte dan konfirmasi harus sama.');
                query('UPDATE admin SET password_hash=?,auth_version=auth_version+1 WHERE id=1',[password_hash($p,PASSWORD_DEFAULT)]);
                authenticate(admin()); $target='?settings=1'; break;
            default: throw new InvalidArgumentException('Aksi tidak dikenal.');
        }
        $_SESSION['notice'] = match($action) {'add_task'=>'Task ditambahkan.','toggle_task'=>'Progress diperbarui.','theme'=>'Tema disimpan.','password'=>'Password diperbarui.',default=>'Perubahan disimpan.'};
        redirect($target);
    } catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
      catch (PDOException $e) { error_log($e->getMessage()); $error='Perubahan gagal disimpan. Coba lagi.'; }
}
$notice = $_SESSION['notice'] ?? ''; unset($_SESSION['notice']);
$theme = $a['theme'] ?? 'dark';
$pid = max(0,(int)($_GET['project']??0));
$settings = isset($_GET['settings']);
$project = $logged && $pid ? one('SELECT * FROM projects WHERE id=?',[$pid]) : null;
if (!$project) $pid=0;
function pct(int $done, int $total): int { return $total ? (int)round(100*$done/$total) : 0; }
function track(int $done,int $total): void {
    $p=pct($done,$total);
    echo '<progress max="100" value="'.$p.'" aria-label="Progress: '.$p.'%">'.$p.'%</progress>';
}
function btnIcon(string $type,string $label,string $extra=''): void {
    echo '<button type="button" class="icon-btn" title="'.h($label).'" aria-label="'.h($label).'" '.$extra.'>'.icon($type).'</button>';
}
?>
<!doctype html>
<html lang="id" data-theme="<?=h($theme)?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>DevRakit<?= $project ? ' · '.h($project['name']) : '' ?></title><link rel="stylesheet" href="style.css"><script src="app.js" defer></script></head>
<body>
<?php if (!$logged): ?>
<main class="auth-wrap">
  <div class="brand auth-brand"><span class="logo"><?=icon('project')?></span><div><strong>DevRakit<span>.</span></strong><small>Build. Organize. Ship.</small></div></div>
  <section class="panel auth-panel">
  <h1><?=$a?'Welcome back':'Initial setup'?></h1><p class="muted"><?=$a?'Masuk ke personal workspace lu.':'Buat akun admin. Setup hanya dilakukan sekali.'?></p>
  <?php if($error):?><p class="error" role="alert"><?=h($error)?></p><?php endif;?>
  <?php formAction($a?'login':'setup',[],'stack');?>
    <?php if(!$a):?><label>Setup code<input name="setup_code" required autocomplete="off" placeholder="Kode dari terminal"></label><small class="muted">Ambil kode: <code>docker compose exec -u www-data devrakit php /app/bin/account.php setup-code</code></small><?php endif;?>
    <label>Username<input name="username" required maxlength="64" autocomplete="username" placeholder="Username"></label>
    <label>Password<input type="password" name="password" required autocomplete="<?=$a?'current-password':'new-password'?>" <?=$a?'':'minlength="12" maxlength="72"'?> placeholder="Password"></label>
    <?php if(!$a):?><label>Confirm password<input type="password" name="confirm" required minlength="12" maxlength="72" autocomplete="new-password"></label><?php endif;?>
    <button class="primary" type="submit"><?=$a?'Sign in':'Create admin'?></button>
  <?php finishForm();?>
  </section><p class="muted auth-foot"><?=icon('database')?> Private · Self-hosted</p>
</main>
<?php else: ?>
<div class="shell">
<aside class="sidebar">
  <a class="brand" href="?"><span class="logo"><?=icon('project')?></span><div><strong>DevRakit<span>.</span></strong><small>Build. Organize. Ship.</small></div></a>
  <nav aria-label="Main navigation"><small>WORKSPACE</small><a href="?" class="<?=!$settings?'active':''?>"><?=icon('folder')?> My Projects</a><a href="?settings=1" class="<?=$settings?'active':''?>"><?=icon('settings')?> Settings</a></nav>
  <div class="sidebar-bottom"><p>Personal workspace</p><p class="host"><?=icon('database')?> Self-hosted</p><div class="account"><span class="avatar"><?=h(strtoupper(substr($a['username'],0,1)))?></span><span class="account-name"><?=h($a['username'])?><small>Administrator</small></span><?php formAction('logout');?><button class="icon-btn" title="Logout" aria-label="Logout"><?=icon('logout')?></button><?php finishForm();?></div></div>
</aside>
<main class="content">
<?php if($error):?><div class="error" role="alert"><?=h($error)?></div><?php endif;?>
<?php if($notice):?><div class="toast" role="status"><span>✓</span> <?=h($notice)?><button class="icon-btn" type="button" data-close aria-label="Tutup">×</button></div><?php endif;?>
<?php if($settings): ?>
<header class="page-head"><div><p class="eyebrow">WORKSPACE</p><h1>Settings</h1><p class="muted">Atur tampilan dan keamanan akun.</p></div></header>
<section class="panel setting-panel"><h2>Appearance</h2><p class="muted">Pilih tema untuk seluruh workspace.</p>
<?php formAction('theme',[],'theme-options');?>
<button name="theme" value="dark" class="theme-choice <?=$theme==='dark'?'selected':''?>" aria-pressed="<?=$theme==='dark'?'true':'false'?>"><span class="theme-demo dark-demo"><i></i><i></i><i></i></span><span><?=icon('moon')?> Dark <?=$theme==='dark'?' · Active':''?></span></button>
<button name="theme" value="light" class="theme-choice <?=$theme==='light'?'selected':''?>" aria-pressed="<?=$theme==='light'?'true':'false'?>"><span class="theme-demo light-demo"><i></i><i></i><i></i></span><span><?=icon('sun')?> Light <?=$theme==='light'?' · Active':''?></span></button>
<?php finishForm();?></section>
<section class="panel setting-panel"><h2>Account</h2><p class="muted">Signed in as <strong><?=h($a['username'])?></strong></p><div class="rule"></div><h3>Change password</h3>
<?php formAction('password',[],'stack password-form');?>
<label>Current password<input type="password" name="current" autocomplete="current-password" required></label><label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label><label>Confirm password<input type="password" name="confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label><button class="primary">Save password</button><?php finishForm();?></section>
<?php elseif($project): 
$phases=all('SELECT * FROM phases WHERE project_id=? ORDER BY id',[$pid]);
$tasks=all('SELECT tasks.* FROM tasks JOIN phases ON phases.id=tasks.phase_id WHERE phases.project_id=? ORDER BY tasks.id',[$pid]);
$byPhase=[];$done=0;foreach($tasks as $t){$byPhase[$t['phase_id']][]=$t;$done+=(int)$t['done'];}$total=count($tasks);
?>
<a class="back-link" href="?"><?=icon('back')?> My Projects</a>
<header class="page-head"><div><p class="eyebrow">PROJECT ROADMAP</p><h1><?=h($project['name'])?></h1><p class="muted"><?=h($project['description'])?></p></div><button type="button" class="outline" data-show="new-phase"><?=icon('plus')?> Phase</button></header>
<section class="panel overview"><div class="split"><div><h2>Overall progress</h2><p class="muted"><?=$done?> of <?=$total?> tasks completed</p></div><strong class="percentage"><?=pct($done,$total)?>%</strong></div><?php track($done,$total);?></section>
<?php formAction('add_phase',['project_id'=>$pid],'inline-form panel reveal');?><div id="new-phase" class="inline-fields" hidden><label class="sr-only" for="phase-name">Phase name</label><input id="phase-name" name="name" required maxlength="180" placeholder="Phase name..."><button class="primary">Add</button><button class="quiet" type="button" data-hide>Cancel</button></div><?php finishForm();?>
<?php if(!$phases):?><section class="panel empty"><span class="empty-icon"><?=icon('folder')?></span><h2>No phases yet</h2><p class="muted">Tambahkan phase pertama untuk mulai roadmap.</p><button class="primary" type="button" data-show="new-phase"><?=icon('plus')?> Add phase</button></section><?php endif;?>
<?php foreach($phases as $p):$rows=$byPhase[$p['id']]??[];$pd=array_sum(array_column($rows,'done'));$fields=['project_id'=>$pid,'phase_id'=>$p['id']];?>
<section class="panel phase" id="phase-<?=$p['id']?>"><div class="phase-head"><h2><?=icon('folder')?> <?=h($p['name'])?></h2><span class="phase-count"><?=$pd?>/<?=count($rows)?></span><?php btnIcon('edit','Edit phase','data-show="edit-phase-'.$p['id'].'"');?><?php formAction('delete_phase',$fields,'smallform');?><button class="icon-btn danger" data-confirm="Hapus phase ini dan semua task di dalamnya?" aria-label="Hapus phase" title="Hapus phase"><?=icon('trash')?></button><?php finishForm();?></div>
<?php formAction('edit_phase',$fields,'inline-form');?><div id="edit-phase-<?=$p['id']?>" class="inline-fields" hidden><input name="name" aria-label="Nama phase" required maxlength="180" value="<?=h($p['name'])?>"><button class="primary">Save</button><button type="button" class="quiet" data-hide>Cancel</button></div><?php finishForm();?>
<div class="tasks">
<?php foreach($rows as $t):$tf=$fields+['task_id'=>$t['id']];?>
<div class="task <?=$t['done']?'done':''?>"><?php formAction('toggle_task',$tf,'toggle-form');?><button class="task-toggle" type="submit" role="checkbox" aria-checked="<?=$t['done']?'true':'false'?>"><span class="check-circle"><?=$t['done']?'✓':''?></span><span class="task-name"><?=h($t['name'])?></span></button><?php finishForm();?><?php btnIcon('edit','Edit task','data-show="edit-task-'.$t['id'].'"');?><?php formAction('delete_task',$tf,'smallform');?><button class="icon-btn danger" data-confirm="Hapus task ini?" title="Hapus task" aria-label="Hapus task"><?=icon('trash')?></button><?php finishForm();?></div>
<?php formAction('edit_task',$tf,'inline-form');?><div class="inline-fields" id="edit-task-<?=$t['id']?>" hidden><input name="name" aria-label="Nama task" required maxlength="500" value="<?=h($t['name'])?>"><button class="primary">Save</button><button class="quiet" type="button" data-hide>Cancel</button></div><?php finishForm();?>
<?php endforeach;?>
</div>
<button class="add-task" type="button" data-show="add-task-<?=$p['id']?>" data-hide-self><?=icon('plus')?> Add task</button>
<?php formAction('add_task',$fields,'inline-form');?><div class="inline-fields" id="add-task-<?=$p['id']?>" hidden><input name="name" aria-label="Nama task" required maxlength="500" placeholder="Add task..."><button class="primary">Add</button><button type="button" class="quiet" data-hide>Cancel</button></div><?php finishForm();?>
</section>
<?php endforeach;?>
<?php else:
$projects=all('SELECT p.*, COUNT(t.id) AS total, COALESCE(SUM(t.done),0) AS done FROM projects p LEFT JOIN phases ph ON ph.project_id=p.id LEFT JOIN tasks t ON t.phase_id=ph.id GROUP BY p.id ORDER BY p.id DESC');
?>
<header class="page-head"><div><p class="eyebrow">WORKSPACE</p><h1>My Projects</h1><p class="muted">Kelola roadmap project lu dalam satu tempat.</p></div><button class="primary" type="button" data-show="new-project"><?=icon('plus')?> New project</button></header>
<?php formAction('add_project',[],'inline-form');?><section class="panel stack reveal" id="new-project" hidden><h2>New project</h2><label>Project name<input name="name" required maxlength="180" placeholder="DroidEngine"></label><label>Description<textarea name="description" maxlength="1000" rows="2" placeholder="Deskripsi singkat..."></textarea></label><div class="actions"><button class="primary">Create project</button><button class="quiet" type="button" data-hide>Cancel</button></div></section><?php finishForm();?>
<?php if(!$projects):?><section class="panel empty"><span class="empty-icon"><?=icon('project')?></span><h2>No projects yet</h2><p class="muted">Buat project pertama, lalu mulai susun roadmap.</p><button class="primary" type="button" data-show="new-project"><?=icon('plus')?> New project</button></section><?php endif;?>
<div class="project-grid">
<?php foreach($projects as $p):$fields=['project_id'=>$p['id']];?>
<article class="panel project-card"><div class="split"><span class="project-icon"><?=icon('project')?></span><details class="menu"><summary class="icon-btn" aria-label="Project options"><?=icon('more')?></summary><div class="menu-box"><button type="button" data-show="project-edit-<?=$p['id']?>"><?=icon('edit')?> Edit project</button><?php formAction('delete_project',$fields);?><button class="danger" data-confirm="Hapus project ini beserta seluruh phase dan task?" ><?=icon('trash')?> Delete project</button><?php finishForm();?></div></details></div><h2><?=h($p['name'])?></h2><p class="muted description"><?=h($p['description'])?></p><div class="split progress-label"><span class="muted">Progress</span><strong><?=pct((int)$p['done'],(int)$p['total'])?>%</strong></div><?php track((int)$p['done'],(int)$p['total']);?><p class="muted small"><?=$p['done']?>/<?=$p['total']?> tasks completed</p><a class="outline open-project" href="?project=<?=$p['id']?>">Open project <span>→</span></a>
<?php formAction('edit_project',$fields);?><div class="stack edit-project" id="project-edit-<?=$p['id']?>" hidden><label>Project name<input name="name" required maxlength="180" value="<?=h($p['name'])?>"></label><label>Description<textarea name="description" rows="2" maxlength="1000"><?=h($p['description'])?></textarea></label><div class="actions"><button class="primary">Save</button><button class="quiet" type="button" data-hide>Cancel</button></div></div><?php finishForm();?>
</article><?php endforeach;?>
</div>
<?php endif;?>
<footer>DevRakit · Build. Organize. Ship.</footer>
</main></div>
<?php endif;?>
</body></html>
