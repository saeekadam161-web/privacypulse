<?php
// Creates tables and loads fictional sample data. Run: http://localhost/privacypulse/setup.php
require 'lib.php'; require 'rules.php';
$installed = true;
try { q('SELECT 1 FROM users'); } catch (PDOException $x) { $installed = false; }
if ($installed && empty($_SESSION['user'])) exit('Already installed. <a href="index.php">Log in</a> first, then reopen this page to reset the demo data.');
if ($_SERVER['REQUEST_METHOD']!=='POST') {
    exit('<form method="post">'.csrf().'<p>'.($installed?'This erases all records and reloads sample data.':'Create tables and load sample data.').'</p><button>Continue</button></form>');
}
if (!hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')) exit('Bad request');

$id = DB_DRIVER==='sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
$tables = [
 'users'=>'username VARCHAR(50), password VARCHAR(255)',
 'inventory'=>'name VARCHAR(100), categories VARCHAR(255), location VARCHAR(100), purpose VARCHAR(255), sensitivity VARCHAR(10), retention_days INT, encrypted INT',
 'people'=>'name VARCHAR(100), email VARCHAR(150)',
 'consents'=>'person_id INT, purpose VARCHAR(255), given_on DATE, withdrawn_on DATE NULL, status VARCHAR(20)',
 'requests'=>'kind VARCHAR(20), person VARCHAR(100), details VARCHAR(255), opened_on DATE, due_on DATE, status VARCHAR(20)',
 'vendors'=>'name VARCHAR(100), service VARCHAR(100), location VARCHAR(60), contract INT, breach_clause INT, assessed_on DATE NULL',
 'controls'=>'framework VARCHAR(20), name VARCHAR(150), unit VARCHAR(10), required INT, current INT, severity VARCHAR(10), ref VARCHAR(80), fix VARCHAR(255)',
 'incidents'=>'title VARCHAR(150), noticed_at DATETIME, cert_at DATETIME NULL, board_at DATETIME NULL',
 'baseline'=>'taken_at DATETIME, data TEXT',
];
foreach ($tables as $t=>$cols) { db()->exec("DROP TABLE IF EXISTS $t"); db()->exec("CREATE TABLE $t (id $id, $cols)"); }
function ins(string $t, array $data) { foreach ($data as $r) q("INSERT INTO $t VALUES (NULL,".implode(',',array_fill(0,count($r),'?')).')', $r); }
$d = fn(int $days)=>date('Y-m-d', strtotime("$days days"));
$t = fn(int $hours)=>date('Y-m-d H:i:s', strtotime("$hours hours"));

ins('users', [['admin', password_hash('admin123', PASSWORD_DEFAULT)]]);
ins('inventory', [
 ['Student admissions','Name, address, phone, marks','MySQL - campus server','Process admissions','Medium',1095,1],
 ['Fee payments','Name, bank reference, amount','Payment gateway','Collect and reconcile fees','High',2555,1],
 ['Library members','Name, email, borrowing history','Library PC','Lend books','Low',365,0],
 ['Scholarship forms','Income certificate, ID copy','Shared drive','','High',0,0],
]);
ins('people', [['Aarav Demo','aarav@example.com'],['Diya Demo','diya@example.com'],['Kabir Demo','kabir@example.com'],['Meera Demo','meera@example.com']]);
ins('consents', [
 [1,'Admission processing',$d(-200),null,'Active'],
 [2,'Admission processing',$d(-190),null,'Active'],
 [3,'Marketing emails',$d(-300),$d(-20),'Withdrawn'],
]);
ins('requests', [
 ['Erasure','Kabir Demo','Delete marketing data',$d(-100),$d(-10),'Open'],
 ['Grievance','Diya Demo','Unwanted SMS messages',$d(-15),$d(75),'In progress'],
 ['Access','Aarav Demo','Copy of personal data',$d(-40),$d(50),'Closed'],
]);
ins('vendors', [
 ['CloudHost (sample)','Hosting','India',1,1,$d(-60)],
 ['BulkSMS (sample)','Messaging','India',0,0,null],
 ['MailBlast (sample)','Email','Outside India',1,0,$d(-500)],
]);
ins('controls', [
 ['DPDP','Privacy notice published in clear language','yes',1,1,'High','DPDP s.5, Rule 3','Publish a standalone, itemised notice.'],
 ['DPDP','Contact person for data questions published','yes',1,0,'Medium','DPDP s.8(9), Rule 9','Publish a contact person or Data Protection Officer.'],
 ['DPDP','Access control on personal data','yes',1,1,'High','DPDP Rule 6','Restrict access by role and review it.'],
 ['DPDP','Backups for continued processing','yes',1,1,'Medium','DPDP Rule 6','Schedule backups and test restores.'],
 ['DPDP','Personal-data access log retention','days',365,200,'High','DPDP Rule 6','Keep these logs for at least one year.'],
 ['CERT-In','ICT log retention within India','days',180,180,'High','CERT-In Directions 2022','Retain rolling 180 days of logs in India.'],
 ['CERT-In','Clocks synced to NIC or NPL time source','yes',1,0,'Medium','CERT-In Directions 2022','Point NTP to NIC/NPL or a source traceable to them.'],
 ['CERT-In','Point of contact registered with CERT-In','yes',1,1,'Medium','CERT-In Directions 2022','Nominate and submit a point of contact.'],
 ['CERT-In','6-hour incident reporting procedure','yes',1,1,'High','CERT-In Directions 2022','Write and rehearse the reporting playbook.'],
]);
ins('incidents', [['Phishing on staff mailbox (sample)',$t(-30),$t(-27),null]]);
ins('baseline', [[date('Y-m-d H:i:s'), json_encode(snapshot())]]);
// Simulate changes made after the baseline so drift is visible in the demo
q("UPDATE controls SET current=90 WHERE name='ICT log retention within India'");
q("UPDATE inventory SET encrypted=0 WHERE name='Fee payments'");
echo 'Done. <a href="index.php">Open PrivacyPulse</a> (demo login: admin / admin123)';
