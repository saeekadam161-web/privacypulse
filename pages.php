<?php
$hidden = fn(string $do)=>csrf().'<input type="hidden" name="do" value="'.$do.'">';
$tone = ['High'=>'bad','Medium'=>'warn','Low'=>'ok'];
$yn = fn($v)=>$v?badge('Yes','ok'):badge('No','bad');
$checks = run_checks(); $gaps = gaps($checks);
$areas = array_values(array_unique(array_column($checks,'area')));
$gapTable = fn(array $g)=>table(['Risk','Area','Item','Gap','Corrective action','Reference'],
    array_map(fn($c)=>[badge($c['sev'],$tone[$c['sev']]),e($c['area']),e($c['item']),e($c['issue']),e($c['fix']),e($c['ref'])], $g));

if ($p==='dashboard'):
    $high = count(array_filter($gaps, fn($c)=>$c['sev']==='High')); $d = drift(); ?>
<div class="stats">
 <div class="card"><span>Readiness score</span><b><?= score($checks) ?>%</b></div>
 <div class="card"><span>Open gaps</span><b><?= count($gaps) ?></b></div>
 <div class="card"><span>High risk</span><b><?= $high ?></b></div>
 <div class="card"><span>Drifted settings</span><b><?= count($d) ?></b></div>
</div>
<div class="card"><h2>Score by area</h2>
<?php $scores = array_map(fn($a)=>score($checks,$a), $areas); ?>
 <div id="bars"><?php foreach ($areas as $i=>$a) echo '<div class="bar"><span>'.e($a).'</span><i><u style="width:'.$scores[$i].'%"></u></i><em>'.$scores[$i].'%</em></div>'; ?></div>
 <div id="chartbox" hidden><canvas id="chart"></canvas></div>
</div>
<div class="card"><h2>Configuration drift since last baseline</h2>
 <?= table(['Setting','Approved','Now'], array_map(fn($r)=>array_map('e',$r), $d)) ?>
 <form method="post"><?= $hidden('baseline') ?><button>Approve current state as baseline</button></form></div>
<div class="card"><h2>Top risk alerts</h2><?= $gapTable(array_slice($gaps,0,6)) ?></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
if (window.Chart) { // plain CSS bars remain as the offline fallback
  document.getElementById('bars').hidden = true;
  document.getElementById('chartbox').hidden = false;
  new Chart(document.getElementById('chart'), {type:'bar',
    data:{labels:<?= json_encode($areas) ?>, datasets:[{label:'Readiness %', data:<?= json_encode($scores) ?>, backgroundColor:'#0f766e'}]},
    options:{maintainAspectRatio:false, scales:{y:{min:0,max:100}}, plugins:{legend:{display:false}}}});
}
</script>

<?php elseif ($p==='inventory'): ?>
<form method="post" class="card form"><?= $hidden('add_data') ?>
 <input name="name" placeholder="Data set name" required><input name="categories" placeholder="Personal data collected">
 <input name="location" placeholder="Where it is stored"><input name="purpose" placeholder="Purpose">
 <select name="sensitivity"><option>Low</option><option selected>Medium</option><option>High</option></select>
 <input name="retention" type="number" min="0" placeholder="Retention (days)">
 <label><input type="checkbox" name="encrypted"> Encrypted</label><button>Add data set</button></form>
<?= table(['Data set','Data collected','Stored in','Purpose','Sensitivity','Retention','Encrypted','Actions'], array_map(fn($r)=>[
 e($r['name']),e($r['categories']),e($r['location']),e($r['purpose']?:'-'),badge($r['sensitivity'],$tone[$r['sensitivity']]??'warn'),e($r['retention_days']?:'-'),$yn($r['encrypted']),
 btn('toggle_enc',$r['id'],'Toggle encryption').btn('del_data',$r['id'],'Delete')], rows('SELECT * FROM inventory'))) ?>

<?php elseif ($p==='consent'): ?>
<form method="post" class="card form"><?= $hidden('add_person') ?><input name="name" placeholder="Person name" required><input name="email" type="email" placeholder="Email"><button>Add person</button></form>
<form method="post" class="card form"><?= $hidden('add_consent') ?><select name="person"><?php foreach (rows('SELECT * FROM people ORDER BY name') as $x) echo '<option value="'.(int)$x['id'].'">'.e($x['name']).'</option>'; ?></select>
 <input name="purpose" placeholder="Consent purpose" required><button>Record consent</button></form>
<?= table(['Person','Purpose','Given','Withdrawn','Status','Action'], array_map(fn($r)=>[
 e($r['name']),e($r['purpose']),e($r['given_on']),e($r['withdrawn_on']?:'-'),badge($r['status'],$r['status']==='Active'?'ok':'warn'),
 $r['status']==='Active'?btn('withdraw',$r['id'],'Withdraw'):''], rows('SELECT c.*, p.name FROM consents c JOIN people p ON p.id=c.person_id ORDER BY c.id DESC'))) ?>

<?php elseif ($p==='requests'): ?>
<form method="post" class="card form"><?= $hidden('add_request') ?><select name="kind"><option>Erasure</option><option>Access</option><option>Correction</option><option>Grievance</option></select>
 <input name="person" placeholder="Person name" required><input name="details" placeholder="Details"><button>Log request</button></form>
<?= table(['#','Type','Person','Details','Opened','Due','Status','Actions'], array_map(fn($r)=>[
 (int)$r['id'],e($r['kind']),e($r['person']),e($r['details']),e($r['opened_on']),
 e($r['due_on']).($r['status']!=='Closed'&&$r['due_on']<today()?' '.badge('Overdue','bad'):''), e($r['status']),
 $r['status']==='Closed'?'':btn('progress',$r['id'],'Start').btn('close',$r['id'],'Close')], rows('SELECT * FROM requests ORDER BY due_on'))) ?>

<?php elseif ($p==='vendors'):
    $risk = function($v){ $s=($v['contract']?0:40)+($v['breach_clause']?0:25)+(days_since($v['assessed_on'])<=365?0:20)+($v['location']==='India'?0:15);
        return badge($s.'/100', $s>=50?'bad':($s>=20?'warn':'ok')); }; ?>
<form method="post" class="card form"><?= $hidden('add_vendor') ?><input name="name" placeholder="Vendor name" required><input name="service" placeholder="Service">
 <select name="location"><option>India</option><option>Outside India</option></select>
 <label><input type="checkbox" name="contract"> Contract</label><label><input type="checkbox" name="breach"> Breach clause</label><label><input type="checkbox" name="assessed"> Assessed today</label><button>Add vendor</button></form>
<?= table(['Vendor','Service','Location','Contract','Breach clause','Last assessed','Risk','Actions'], array_map(fn($r)=>[
 e($r['name']),e($r['service']),e($r['location']),$yn($r['contract']),$yn($r['breach_clause']),e($r['assessed_on']?:'Never'),$risk($r),
 btn('toggle_contract',$r['id'],'Toggle contract').btn('toggle_clause',$r['id'],'Toggle clause').btn('assess',$r['id'],'Mark assessed')], rows('SELECT * FROM vendors'))) ?>
<p class="note">Risk points (our own weighting): no contract 40, no breach clause 25, stale assessment 20, outside India 15.</p>

<?php elseif ($p==='controls'): ?>
<?= table(['Framework','Safeguard','Required','Current value','Status'], array_map(fn($r)=>[
 e($r['framework']),e($r['name']).'<br><small>'.e($r['ref']).'</small>', $r['unit']==='yes'?'Yes':e($r['required'].' days'),
 '<form method="post" class="inline">'.$hidden('set_control').'<input type="hidden" name="id" value="'.(int)$r['id'].'">'.
 ($r['unit']==='yes' ? '<select name="value"><option value="1"'.($r['current']?' selected':'').'>Yes</option><option value="0"'.($r['current']?'':' selected').'>No</option></select>'
   : '<input type="number" min="0" name="value" value="'.(int)$r['current'].'" class="num">').'<button class="small">Save</button></form>',
 $r['current']>=$r['required']?badge('Met','ok'):badge('Gap','bad')], rows('SELECT * FROM controls ORDER BY framework'))) ?>

<?php elseif ($p==='incidents'): ?>
<form method="post" class="card form"><?= $hidden('add_incident') ?><input name="title" placeholder="What happened" required><label>Noticed at <input type="datetime-local" name="noticed" required></label><button>Log incident</button></form>
<?php $cell = function($r,$col,$hrs,$do){ $start=strtotime($r['noticed_at']); $end=$start+$hrs*3600;
    if ($r[$col]) return strtotime($r[$col])<=$end ? badge('Filed in time','ok') : badge('Filed late','bad');
    $left=$end-time();
    return ($left>0?badge(floor($left/3600).'h '.floor($left%3600/60).'m left','warn'):badge('Overdue','bad')).' '.btn($do,$r['id'],'Mark filed'); };
echo table(['Incident','Noticed','CERT-In (6h)','DPDP Board detailed report (72h)'], array_map(fn($r)=>[e($r['title']),e($r['noticed_at']),$cell($r,'cert_at',6,'cert_done'),$cell($r,'board_at',72,'board_done')], rows('SELECT * FROM incidents ORDER BY noticed_at DESC'))); ?>
<p class="note">For a personal data breach, DPDP also requires informing affected people and the Board without delay, before the 72-hour detailed report.</p>

<?php elseif ($p==='report'): $d=drift(); ?>
<button onclick="print()" class="noprint">Print / save as PDF</button>
<div class="card"><p>Generated <?= e(date('d M Y, H:i')) ?> IST by <?= e($_SESSION['user']) ?></p>
<p><b>Overall readiness: <?= score($checks) ?>%</b>. <?= count($checks)-count($gaps) ?> of <?= count($checks) ?> checks passed.</p>
<?= table(['Area','Score'], array_map(fn($a)=>[e($a),score($checks,$a).'%'], $areas)) ?></div>
<div class="card"><h2>Gaps and corrective actions</h2><?= $gapTable($gaps) ?></div>
<div class="card"><h2>Drift from baseline</h2><?= table(['Setting','Approved','Now'], array_map(fn($r)=>array_map('e',$r), $d)) ?></div>
<p class="note">Score = passed checks weighted High 3, Medium 2, Low 1. Most DPDP duties for organisations take effect in May 2027, so this measures readiness.</p>
<?php endif; ?>
