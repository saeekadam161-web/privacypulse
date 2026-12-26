<?php
// Rule-based compliance engine. Every check yields pass/fail, severity, reference and a fix.
function days_since(?string $d): int { return $d ? (int)floor((time()-strtotime($d))/86400) : 9999; }

function run_checks(): array {
    $out = [];
    $add = function($area,$item,$ok,$sev,$ref,$issue,$fix) use (&$out) {
        $out[] = compact('area','item','ok','sev','ref','issue','fix');
    };
    foreach (rows('SELECT * FROM inventory') as $i) {
        $n = $i['name'];
        $add('Inventory',$n, trim((string)$i['purpose'])!=='', 'Medium','DPDP s.5, s.6','No stated purpose','Record the specific purpose and show it in the privacy notice.');
        $add('Inventory',$n, (int)$i['encrypted']===1, $i['sensitivity']==='High'?'High':'Medium','DPDP s.8(5), Rule 6','Data is not encrypted or masked','Enable encryption, masking or tokenisation.');
        $add('Inventory',$n, (int)$i['retention_days']>0, 'Medium','DPDP s.8(7), Rule 8','No retention period','Define when this data is erased.');
    }
    foreach (rows("SELECT p.name, COUNT(c.id) n FROM people p LEFT JOIN consents c ON c.person_id=p.id AND c.status='Active' GROUP BY p.id, p.name") as $p)
        $add('Consent',$p['name'], $p['n']>0, 'High','DPDP s.6','No active consent on record','Collect fresh consent, or stop consent-based processing for this person.');
    foreach (rows('SELECT * FROM requests') as $r) {
        $late = $r['status']!=='Closed' && $r['due_on'] < today();
        $add('Requests', $r['kind'].' #'.$r['id'], !$late, 'High', $r['kind']==='Grievance'?'DPDP s.13, Rule 14':'DPDP s.11-12, Rule 14','Request is past its due date','Resolve it now and record the response sent.');
    }
    foreach (rows('SELECT * FROM vendors') as $v) {
        $n = $v['name'];
        $add('Vendors',$n, (int)$v['contract']===1, 'High','DPDP s.8(2), Rule 6','No data processing contract','Sign a contract with security safeguard terms.');
        $add('Vendors',$n, (int)$v['breach_clause']===1, 'Medium','DPDP s.8(6)','No breach notification clause','Require the vendor to report incidents to you immediately.');
        $add('Vendors',$n, days_since($v['assessed_on'])<=365, 'Medium','Good practice','Not assessed in the last 12 months','Re-run the vendor assessment.');
    }
    foreach (rows('SELECT * FROM controls') as $c)
        $add($c['framework'],$c['name'], (int)$c['current']>=(int)$c['required'], $c['severity'], $c['ref'],
             $c['unit']==='yes' ? 'Control is not in place' : 'Value is '.$c['current'].' '.$c['unit'].', needs '.$c['required'], $c['fix']);
    foreach (rows('SELECT * FROM incidents') as $x) {
        $start = strtotime($x['noticed_at']);
        foreach ([['CERT-In','cert_at',6,'CERT-In Directions 2022'],['DPDP Board','board_at',72,'DPDP Rule 7']] as [$who,$col,$hrs,$ref]) {
            $done = $x[$col] ? strtotime($x[$col]) : time();
            $add('Incidents',$x['title'], $done-$start <= $hrs*3600, 'High',$ref,"$who report missed the {$hrs}-hour window",'File the report immediately and record why it was late.');
        }
    }
    return $out;
}

function score(array $checks, ?string $area = null): int {
    $w = ['High'=>3,'Medium'=>2,'Low'=>1]; $got = $all = 0;
    foreach ($checks as $c) {
        if ($area && $c['area']!==$area) continue;
        $all += $w[$c['sev']]; if ($c['ok']) $got += $w[$c['sev']];
    }
    return $all ? (int)floor(100*$got/$all) : 100;
}
function gaps(array $checks): array {
    $g = array_values(array_filter($checks, fn($c)=>!$c['ok']));
    $w = ['High'=>0,'Medium'=>1,'Low'=>2];
    usort($g, fn($a,$b)=>$w[$a['sev']] <=> $w[$b['sev']]);
    return $g;
}

// Drift: compare today's configuration with the last approved baseline
function snapshot(): array {
    $s = [];
    foreach (rows('SELECT name,current,unit FROM controls') as $r) $s['Control: '.$r['name']] = $r['unit']==='yes' ? ($r['current']?'On':'Off') : $r['current'].' '.$r['unit'];
    foreach (rows('SELECT name,encrypted,retention_days FROM inventory') as $r) $s['Data: '.$r['name']] = ($r['encrypted']?'encrypted':'not encrypted').', retain '.$r['retention_days'].' days';
    foreach (rows('SELECT name,contract,breach_clause,location FROM vendors') as $r) $s['Vendor: '.$r['name']] = ($r['contract']?'contract':'no contract').', '.($r['breach_clause']?'breach clause':'no breach clause').', '.$r['location'];
    return $s;
}
function drift(): array {
    $b = rows('SELECT * FROM baseline ORDER BY id DESC LIMIT 1');
    if (!$b) return [];
    $old = json_decode($b[0]['data'], true); $new = snapshot(); $d = [];
    foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $k)
        if (($old[$k]??null) !== ($new[$k]??null)) $d[] = [$k, $old[$k]??'(not present)', $new[$k]??'(removed)'];
    return $d;
}
