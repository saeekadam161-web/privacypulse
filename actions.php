<?php
// Handles all form submissions (CSRF already checked in index.php)
if (!$post) return;
$id = (int)($_POST['id']??0);
$f = fn(string $k)=>trim((string)($_POST[$k]??''));
$chk = fn(string $k)=>isset($_POST[$k])?1:0;
switch ($do) {
    case 'logout': session_destroy(); go('dashboard');
    case 'add_data':
        if ($f('name')!=='') q('INSERT INTO inventory VALUES (NULL,?,?,?,?,?,?,?)', [$f('name'),$f('categories'),$f('location'),$f('purpose'),in_array($f('sensitivity'),['Low','Medium','High'])?$f('sensitivity'):'Medium',max(0,(int)$f('retention')),$chk('encrypted')]);
        go('inventory');
    case 'toggle_enc': q('UPDATE inventory SET encrypted=1-encrypted WHERE id=?',[$id]); go('inventory');
    case 'del_data': q('DELETE FROM inventory WHERE id=?',[$id]); go('inventory');
    case 'add_person':
        if ($f('name')!=='') q('INSERT INTO people VALUES (NULL,?,?)',[$f('name'),$f('email')]);
        go('consent');
    case 'add_consent':
        if (rows('SELECT id FROM people WHERE id=?',[(int)$f('person')]) && $f('purpose')!=='')
            q("INSERT INTO consents VALUES (NULL,?,?,?,NULL,'Active')",[(int)$f('person'),$f('purpose'),today()]);
        go('consent');
    case 'withdraw': q("UPDATE consents SET status='Withdrawn', withdrawn_on=? WHERE id=?",[today(),$id]); go('consent');
    case 'add_request':
        $kind = in_array($f('kind'),['Access','Correction','Erasure','Grievance'])?$f('kind'):'Access';
        if ($f('person')!=='') q("INSERT INTO requests VALUES (NULL,?,?,?,?,?,'Open')",[$kind,$f('person'),$f('details'),today(),date('Y-m-d',strtotime('+90 days'))]);
        go('requests');
    case 'progress': q("UPDATE requests SET status='In progress' WHERE id=?",[$id]); go('requests');
    case 'close': q("UPDATE requests SET status='Closed' WHERE id=?",[$id]); go('requests');
    case 'add_vendor':
        if ($f('name')!=='') q('INSERT INTO vendors VALUES (NULL,?,?,?,?,?,?)',[$f('name'),$f('service'),$f('location'),$chk('contract'),$chk('breach'),$chk('assessed')?today():null]);
        go('vendors');
    case 'toggle_contract': q('UPDATE vendors SET contract=1-contract WHERE id=?',[$id]); go('vendors');
    case 'toggle_clause': q('UPDATE vendors SET breach_clause=1-breach_clause WHERE id=?',[$id]); go('vendors');
    case 'assess': q('UPDATE vendors SET assessed_on=? WHERE id=?',[today(),$id]); go('vendors');
    case 'set_control': q('UPDATE controls SET current=? WHERE id=?',[max(0,(int)$f('value')),$id]); go('controls');
    case 'baseline': q('INSERT INTO baseline VALUES (NULL,?,?)',[date('Y-m-d H:i:s'),json_encode(snapshot())]); go('dashboard');
    case 'add_incident':
        $ts = strtotime($f('noticed'));
        if ($f('title')!=='' && $ts && $ts<=time()) q('INSERT INTO incidents VALUES (NULL,?,?,NULL,NULL)',[$f('title'),date('Y-m-d H:i:s',$ts)]);
        go('incidents');
    case 'cert_done': q('UPDATE incidents SET cert_at=? WHERE id=? AND cert_at IS NULL',[date('Y-m-d H:i:s'),$id]); go('incidents');
    case 'board_done': q('UPDATE incidents SET board_at=? WHERE id=? AND board_at IS NULL',[date('Y-m-d H:i:s'),$id]); go('incidents');
}
