<?php
require __DIR__.'/config.php';
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax']);
date_default_timezone_set('Asia/Kolkata');

function db(): PDO {
    static $p;
    if ($p) return $p;
    $opt = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
    if (DB_DRIVER === 'sqlite') return $p = new PDO('sqlite:'.(getenv('DB_SQLITE_PATH') ?: __DIR__.'/data.sqlite'), null, null, $opt);
    $root = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS, $opt);
    $root->exec('CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4');
    return $p = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, $opt);
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function rows(string $sql, array $a = []): array { return q($sql,$a)->fetchAll(); }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function today(): string { return date('Y-m-d'); }
function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
}
function go(string $page): never { header('Location: index.php?p='.$page); exit; }

// Small form button that posts one action
function btn(string $do, int $id, string $label): string {
    return '<form method="post" class="inline">'.csrf().'<input type="hidden" name="do" value="'.e($do).'"><input type="hidden" name="id" value="'.$id.'"><button class="small">'.e($label).'</button></form>';
}
function badge(string $text, string $tone): string { return '<span class="badge '.$tone.'">'.e($text).'</span>'; }
function table(array $head, array $body): string {
    $h = '<div class="scroll"><table><tr>';
    foreach ($head as $c) $h .= '<th>'.e($c).'</th>';
    $h .= '</tr>';
    foreach ($body as $r) $h .= '<tr><td>'.implode('</td><td>', $r).'</td></tr>';   // cells are pre-escaped
    if (!$body) $h .= '<tr><td colspan="'.count($head).'">No records yet.</td></tr>';
    return $h.'</table></div>';
}
