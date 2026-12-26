<?php
require 'lib.php'; require 'rules.php';
try { q('SELECT 1 FROM users'); } catch (PDOException $x) { header('Location: setup.php'); exit; }

$post = $_SERVER['REQUEST_METHOD']==='POST';
if ($post && !hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')) exit('Session expired. Reload the page.');
$do = $post ? ($_POST['do']??'') : '';
$error = '';

if ($do==='login') {
    $u = rows('SELECT * FROM users WHERE username=?', [$_POST['username']??'']);
    if ($u && password_verify($_POST['password']??'', $u[0]['password'])) { session_regenerate_id(true); $_SESSION['user']=$u[0]['username']; go('dashboard'); }
    $error = 'Wrong username or password.';
}
if (empty($_SESSION['user'])) {
    echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>PrivacyPulse</title><link rel="stylesheet" href="assets/style.css">';
    echo '<main class="login card"><h1>PrivacyPulse</h1><p>DPDP and CERT-In readiness</p><p class="err">'.e($error).'</p><form method="post" class="stack">'.csrf().'<input type="hidden" name="do" value="login"><input name="username" placeholder="Username" required><input name="password" type="password" placeholder="Password" required><button>Log in</button></form></main>';
    exit;
}
require 'actions.php';

$pages = ['dashboard'=>'Dashboard','inventory'=>'Data inventory','consent'=>'Consent','requests'=>'Requests','vendors'=>'Vendors','controls'=>'Safeguards','incidents'=>'Incidents','report'=>'Report'];
$p = isset($pages[$_GET['p']??'']) ? $_GET['p'] : 'dashboard';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>PrivacyPulse - <?= e($pages[$p]) ?></title><link rel="stylesheet" href="assets/style.css"></head><body>
<header><strong>PrivacyPulse</strong><nav>
<?php foreach ($pages as $k=>$v) echo '<a href="?p='.$k.'"'.($k===$p?' class="on"':'').'>'.e($v).'</a>'; ?>
<form method="post" class="inline"><?= csrf() ?><input type="hidden" name="do" value="logout"><button class="small">Log out</button></form>
</nav></header>
<main><h1><?= e($pages[$p]) ?></h1>
<?php require "pages.php"; ?>
<p class="note">Readiness aid for demonstration. It is not legal advice or a compliance certificate.</p>
</main></body></html>
