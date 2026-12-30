<?php
// 4M Business Manager — one-time installer. Self-locks once config.php exists.
$cfgPath = __DIR__.'/config.php';
$installed = is_file($cfgPath);
$err=''; $done=false;

function seedData($pdo){
  $ins=$pdo->prepare("INSERT INTO records(coll,rid,data) VALUES(?,?,?)");
  $mods=['dashboard','quotations','visits','items','stock','finance','users','activity'];
  $users=[
    ['id'=>'u1','name'=>'Basit Ali','username'=>'admin','pass_hash'=>password_hash('admin123',PASSWORD_DEFAULT),'role'=>'master','perms'=>$mods],
    ['id'=>'u2','name'=>'Sales Executive','username'=>'sales','pass_hash'=>password_hash('sales123',PASSWORD_DEFAULT),'role'=>'employee','perms'=>['dashboard','quotations','visits','items']],
    ['id'=>'u3','name'=>'Accounts Officer','username'=>'accounts','pass_hash'=>password_hash('acc123',PASSWORD_DEFAULT),'role'=>'employee','perms'=>['dashboard','finance','stock','items']],
  ];
  foreach($users as $u){ $ins->execute(['users',$u['id'],json_encode($u)]); }
  $items=[
    ['id'=>'i1','name'=>'Calcium Carbonate (filler)','category'=>'Raw material','unit'=>'kg','rate'=>65,'stock'=>4200,'minStock'=>1000],
    ['id'=>'i2','name'=>'White Masterbatch','category'=>'Raw material','unit'=>'kg','rate'=>420,'stock'=>380,'minStock'=>200],
    ['id'=>'i3','name'=>'PVC Resin K-67','category'=>'Raw material','unit'=>'kg','rate'=>255,'stock'=>150,'minStock'=>500],
    ['id'=>'i4','name'=>'Extruder Heater Band','category'=>'Spare part','unit'=>'pc','rate'=>2800,'stock'=>22,'minStock'=>10],
    ['id'=>'i5','name'=>'VFD 7.5kW','category'=>'Spare part','unit'=>'pc','rate'=>62000,'stock'=>3,'minStock'=>2],
    ['id'=>'i6','name'=>'Preventive Maintenance (AMC)','category'=>'Service','unit'=>'month','rate'=>85000,'stock'=>0,'minStock'=>0],
  ];
  foreach($items as $r){ $ins->execute(['items',$r['id'],json_encode($r)]); }
  $quotes=[
    ['id'=>'q1','number'=>'4M-Q-1001','client'=>'Al-Noor Plastics','date'=>'2026-12-22','status'=>'Sent','createdBy'=>'Sales Executive','taxPct'=>0,'lines'=>[['name'=>'Calcium Carbonate (filler)','qty'=>2000,'rate'=>65],['name'=>'White Masterbatch','qty'=>100,'rate'=>420]]],
    ['id'=>'q2','number'=>'4M-Q-1002','client'=>'Sharif Pipe Industries','date'=>'2026-12-27','status'=>'Draft','createdBy'=>'Sales Executive','taxPct'=>0,'lines'=>[['name'=>'Preventive Maintenance (AMC)','qty'=>3,'rate'=>85000]]],
  ];
  foreach($quotes as $r){ $ins->execute(['quotations',$r['id'],json_encode($r)]); }
  $visits=[
    ['id'=>'v1','client'=>'Al-Noor Plastics','contact'=>'Mr. Imran','date'=>'2026-12-20','purpose'=>'Material cost audit','outcome'=>'Interested in filler + masterbatch supply','nextAction'=>'Send quotation','by'=>'Sales Executive'],
    ['id'=>'v2','client'=>'Sharif Pipe Industries','contact'=>'Mr. Tariq','date'=>'2026-12-26','purpose'=>'Machine breakdown survey','outcome'=>'Needs AMC for 3 extruders','nextAction'=>'Quote AMC','by'=>'Sales Executive'],
  ];
  foreach($visits as $r){ $ins->execute(['visits',$r['id'],json_encode($r)]); }
  $fin=[
    ['id'=>'f1','type'=>'income','category'=>'Consulting','amount'=>120000,'date'=>'2026-12-15','note'=>'Plant assessment — Al-Noor','by'=>'Accounts Officer'],
    ['id'=>'f2','type'=>'expense','category'=>'Travel','amount'=>9500,'date'=>'2026-12-18','note'=>'Site visits fuel','by'=>'Accounts Officer'],
    ['id'=>'f3','type'=>'income','category'=>'Material supply','amount'=>243000,'date'=>'2026-12-24','note'=>'Filler + masterbatch order','by'=>'Accounts Officer'],
    ['id'=>'f4','type'=>'expense','category'=>'Procurement','amount'=>150000,'date'=>'2026-12-24','note'=>'Stock purchase — calcium','by'=>'Accounts Officer'],
  ];
  foreach($fin as $r){ $ins->execute(['finance',$r['id'],json_encode($r)]); }
  $sm=[
    ['id'=>'s1','itemId'=>'i1','itemName'=>'Calcium Carbonate (filler)','type'=>'in','qty'=>5000,'date'=>'2026-12-10','note'=>'Opening stock','by'=>'Accounts Officer'],
    ['id'=>'s2','itemId'=>'i1','itemName'=>'Calcium Carbonate (filler)','type'=>'out','qty'=>800,'date'=>'2026-12-23','note'=>'Sold to Al-Noor','by'=>'Accounts Officer'],
  ];
  foreach($sm as $r){ $ins->execute(['stockmoves',$r['id'],json_encode($r)]); }
  $act=[
    ['id'=>'a1','ts'=>'2026-12-24T10:12:00','by'=>'Accounts Officer','role'=>'employee','action'=>'Added income Rs 243,000 · Material supply'],
    ['id'=>'a2','ts'=>'2026-12-27T09:40:00','by'=>'Sales Executive','role'=>'employee','action'=>'Created quotation 4M-Q-1002 · Sharif Pipe Industries'],
  ];
  foreach($act as $r){ $ins->execute(['activity',$r['id'],json_encode($r)]); }
  $ins->execute(['meta','app',json_encode(['id'=>'app','counter'=>1002])]);
}

if($_SERVER['REQUEST_METHOD']==='POST' && !$installed){
  $host=trim(isset($_POST['host'])?$_POST['host']:'localhost');
  $db=trim(isset($_POST['db'])?$_POST['db']:'');
  $user=trim(isset($_POST['user'])?$_POST['user']:'');
  $pass=(string)(isset($_POST['pass'])?$_POST['pass']:'');
  if($db===''||$user===''){ $err='Database name and database user are required.'; }
  else{
    try{
      $pdo=new PDO('mysql:host='.$host.';dbname='.$db.';charset=utf8mb4',$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
      $pdo->exec("CREATE TABLE IF NOT EXISTS records (coll VARCHAR(32) NOT NULL, rid VARCHAR(64) NOT NULL, data LONGTEXT NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (coll,rid)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
      $cnt=$pdo->query("SELECT COUNT(*) c FROM records")->fetch(PDO::FETCH_ASSOC)['c'];
      if($cnt==0){ seedData($pdo); }
      $cfg="<?php\nreturn ".var_export(['host'=>$host,'db'=>$db,'user'=>$user,'pass'=>$pass],true).";\n";
      if(@file_put_contents($cfgPath,$cfg)===false){ $err='Connected and seeded, but could not write config.php — check that the staff/ folder is writable (755).'; }
      else{ $installed=true; $done=true; }
    }catch(Exception $e){ $err='Could not connect to the database: '.htmlspecialchars($e->getMessage()); }
  }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>4M Business Manager — Setup</title>
<style>
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#12262B;color:#12262B;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.card{background:#fff;border-radius:18px;max-width:460px;width:100%;padding:30px 28px;box-shadow:0 30px 60px -20px rgba(0,0,0,.5)}
h1{font-size:20px;margin:0 0 4px}.sub{color:#51646B;font-size:13px;margin-bottom:18px}
label{display:block;font-size:12px;font-weight:700;margin:12px 0 5px}
input{width:100%;padding:11px 12px;border:1px solid #E2E9EC;border-radius:10px;background:#F4F7F8;box-sizing:border-box}
input:focus{outline:2px solid #0E7C7B;background:#fff}
button{margin-top:18px;width:100%;background:#0E7C7B;color:#fff;border:0;border-radius:10px;padding:12px;font-weight:700;font-size:14px;cursor:pointer}
.err{background:#FDECE7;color:#C62F2F;padding:10px 12px;border-radius:9px;font-size:13px;margin-bottom:12px}
.ok{background:#E6F4EC;color:#1F9254;padding:12px 14px;border-radius:9px;font-size:13.5px;line-height:1.5}
.note{font-size:12px;color:#51646B;margin-top:14px;line-height:1.5}
code{background:#F4F7F8;padding:1px 5px;border-radius:5px}
a.btn{display:block;text-align:center;margin-top:16px;background:#12262B;color:#fff;border-radius:10px;padding:12px;font-weight:700;text-decoration:none}
</style></head><body>
<div class="card">
<?php if($done): ?>
  <h1>✓ Setup complete</h1>
  <div class="ok">The database is connected and the app is ready.<br><br><b>First login (change these after):</b><br>Username <code>admin</code> · Password <code>admin123</code></div>
  <div class="note">For security, this installer is now locked (it will not run again while <code>config.php</code> exists). You can delete <code>install.php</code> from the <code>staff/</code> folder if you wish.</div>
  <a class="btn" href="./">Open the Business Manager →</a>
<?php elseif($installed): ?>
  <h1>Already set up</h1>
  <div class="note">This app is already connected to its database. The installer is locked. To reconnect, delete <code>config.php</code> from the <code>staff/</code> folder first.</div>
  <a class="btn" href="./">Open the Business Manager →</a>
<?php else: ?>
  <h1>4M Business Manager — Setup</h1>
  <div class="sub">Enter the MySQL database you created in cPanel. These details are saved only on your server.</div>
  <?php if($err): ?><div class="err"><?php echo $err; ?></div><?php endif; ?>
  <form method="post">
    <label>Database host</label><input name="host" value="localhost">
    <label>Database name</label><input name="db" placeholder="e.g. mconsult_4mbm" autocomplete="off">
    <label>Database user</label><input name="user" placeholder="e.g. mconsult_4m" autocomplete="off">
    <label>Database password</label><input name="pass" type="password" autocomplete="off">
    <button type="submit">Connect &amp; install</button>
  </form>
  <div class="note">In cPanel → <b>MySQL Databases</b>: create a database, create a user, then add the user to the database with <b>ALL PRIVILEGES</b>. Use the full names cPanel shows (they start with your account prefix).</div>
<?php endif; ?>
</div></body></html>
