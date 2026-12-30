<?php
// 4M Business Manager — data layer (SQLite, no credentials needed)

function db_dir(){ return __DIR__.'/data'; }
function db_path(){ return db_dir().'/app.sqlite'; }

function pdo_db(){
  static $pdo = null;
  if($pdo === null){
    $d = db_dir();
    if(!is_dir($d)){ @mkdir($d, 0755, true); @file_put_contents($d.'/.htaccess', "Require all denied\nDeny from all\n"); }
    $pdo = new PDO('sqlite:'.db_path(), null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA busy_timeout=5000');
  }
  return $pdo;
}

function ensure_init(){
  $pdo = pdo_db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS records (coll TEXT NOT NULL, rid TEXT NOT NULL, data TEXT NOT NULL, updated_at TEXT DEFAULT (datetime('now')), PRIMARY KEY (coll,rid))");
  $c = $pdo->query("SELECT COUNT(*) AS c FROM records")->fetch()['c'];
  if($c == 0){ seed_data($pdo); }
}

function seed_data($pdo){
  $ins = $pdo->prepare("INSERT INTO records(coll,rid,data) VALUES(?,?,?)");
  $mods = ['dashboard','quotations','visits','items','stock','finance','users','activity'];
  $users = [
    ['id'=>'u1','name'=>'Basit Ali','username'=>'admin','pass_hash'=>password_hash('admin123',PASSWORD_DEFAULT),'role'=>'master','perms'=>$mods],
    ['id'=>'u2','name'=>'Sales Executive','username'=>'sales','pass_hash'=>password_hash('sales123',PASSWORD_DEFAULT),'role'=>'employee','perms'=>['dashboard','quotations','visits','items']],
    ['id'=>'u3','name'=>'Accounts Officer','username'=>'accounts','pass_hash'=>password_hash('acc123',PASSWORD_DEFAULT),'role'=>'employee','perms'=>['dashboard','finance','stock','items']],
  ];
  foreach($users as $u){ $ins->execute(['users',$u['id'],json_encode($u)]); }
  $items = [
    ['id'=>'i1','name'=>'Calcium Carbonate (filler)','category'=>'Raw material','unit'=>'kg','rate'=>65,'stock'=>4200,'minStock'=>1000],
    ['id'=>'i2','name'=>'White Masterbatch','category'=>'Raw material','unit'=>'kg','rate'=>420,'stock'=>380,'minStock'=>200],
    ['id'=>'i3','name'=>'PVC Resin K-67','category'=>'Raw material','unit'=>'kg','rate'=>255,'stock'=>150,'minStock'=>500],
    ['id'=>'i4','name'=>'Extruder Heater Band','category'=>'Spare part','unit'=>'pc','rate'=>2800,'stock'=>22,'minStock'=>10],
    ['id'=>'i5','name'=>'VFD 7.5kW','category'=>'Spare part','unit'=>'pc','rate'=>62000,'stock'=>3,'minStock'=>2],
    ['id'=>'i6','name'=>'Preventive Maintenance (AMC)','category'=>'Service','unit'=>'month','rate'=>85000,'stock'=>0,'minStock'=>0],
  ];
  foreach($items as $r){ $ins->execute(['items',$r['id'],json_encode($r)]); }
  $quotes = [
    ['id'=>'q1','number'=>'4M-Q-1001','client'=>'Al-Noor Plastics','date'=>'2026-12-22','status'=>'Sent','createdBy'=>'Sales Executive','taxPct'=>0,'lines'=>[['name'=>'Calcium Carbonate (filler)','qty'=>2000,'rate'=>65],['name'=>'White Masterbatch','qty'=>100,'rate'=>420]]],
    ['id'=>'q2','number'=>'4M-Q-1002','client'=>'Sharif Pipe Industries','date'=>'2026-12-27','status'=>'Draft','createdBy'=>'Sales Executive','taxPct'=>0,'lines'=>[['name'=>'Preventive Maintenance (AMC)','qty'=>3,'rate'=>85000]]],
  ];
  foreach($quotes as $r){ $ins->execute(['quotations',$r['id'],json_encode($r)]); }
  $visits = [
    ['id'=>'v1','client'=>'Al-Noor Plastics','contact'=>'Mr. Imran','phone'=>'0300-1234567','date'=>'2026-12-20','purpose'=>'Material cost audit','coordination'=>'Reviewed current filler usage and costs with the plant head.','outcome'=>'Interested in filler + masterbatch supply','nextStep'=>'Send quotation for filler + masterbatch','nextFollowup'=>'2027-01-05','scope'=>'Calcium carbonate filler, white masterbatch','by'=>'Sales Executive','byId'=>'u2'],
    ['id'=>'v2','client'=>'Sharif Pipe Industries','contact'=>'Mr. Tariq','phone'=>'0321-7654321','date'=>'2026-12-26','purpose'=>'Machine breakdown survey','coordination'=>'Inspected 3 extruders with the maintenance team.','outcome'=>'Needs AMC for 3 extruders','nextStep'=>'Quote AMC package','nextFollowup'=>'2027-01-03','scope'=>'Preventive maintenance AMC for 3 extruders','by'=>'Sales Executive','byId'=>'u2'],
  ];
  foreach($visits as $r){ $ins->execute(['visits',$r['id'],json_encode($r)]); }
  $customers = [
    ['id'=>'c1','company'=>'Al-Noor Plastics','contact'=>'Mr. Imran','phone'=>'0300-1234567','email'=>'','address'=>'Industrial Area, Lahore','scope'=>'Filler & masterbatch supply','notes'=>'Price-sensitive; wants monthly supply.','by'=>'Sales Executive','byId'=>'u2'],
    ['id'=>'c2','company'=>'Sharif Pipe Industries','contact'=>'Mr. Tariq','phone'=>'0321-7654321','email'=>'','address'=>'Sheikhupura Road, Lahore','scope'=>'AMC & spare parts','notes'=>'Needs reliable maintenance partner.','by'=>'Sales Executive','byId'=>'u2'],
  ];
  foreach($customers as $r){ $ins->execute(['customers',$r['id'],json_encode($r)]); }
  $fin = [
    ['id'=>'f1','type'=>'income','category'=>'Consulting','amount'=>120000,'date'=>'2026-12-15','note'=>'Plant assessment — Al-Noor','by'=>'Accounts Officer'],
    ['id'=>'f2','type'=>'expense','category'=>'Travel','amount'=>9500,'date'=>'2026-12-18','note'=>'Site visits fuel','by'=>'Accounts Officer'],
    ['id'=>'f3','type'=>'income','category'=>'Material supply','amount'=>243000,'date'=>'2026-12-24','note'=>'Filler + masterbatch order','by'=>'Accounts Officer'],
    ['id'=>'f4','type'=>'expense','category'=>'Procurement','amount'=>150000,'date'=>'2026-12-24','note'=>'Stock purchase — calcium','by'=>'Accounts Officer'],
  ];
  foreach($fin as $r){ $ins->execute(['finance',$r['id'],json_encode($r)]); }
  $sm = [
    ['id'=>'s1','itemId'=>'i1','itemName'=>'Calcium Carbonate (filler)','type'=>'in','qty'=>5000,'date'=>'2026-12-10','note'=>'Opening stock','by'=>'Accounts Officer'],
    ['id'=>'s2','itemId'=>'i1','itemName'=>'Calcium Carbonate (filler)','type'=>'out','qty'=>800,'date'=>'2026-12-23','note'=>'Sold to Al-Noor','by'=>'Accounts Officer'],
  ];
  foreach($sm as $r){ $ins->execute(['stockmoves',$r['id'],json_encode($r)]); }
  $act = [
    ['id'=>'a1','ts'=>'2026-12-24T10:12:00','by'=>'Accounts Officer','role'=>'employee','action'=>'Added income Rs 243,000 · Material supply'],
    ['id'=>'a2','ts'=>'2026-12-27T09:40:00','by'=>'Sales Executive','role'=>'employee','action'=>'Created quotation 4M-Q-1002 · Sharif Pipe Industries'],
  ];
  foreach($act as $r){ $ins->execute(['activity',$r['id'],json_encode($r)]); }
  $ins->execute(['meta','app',json_encode(['id'=>'app','counter'=>1002])]);
  $settings = [
    'id'=>'settings',
    'company'=>[
      'name'=>'4M Consultants',
      'tagline'=>'Man · Machine · Material · Method',
      'phone'=>'+92 346 5836960',
      'email'=>'info@4m-consultants.com',
      'web'=>'4m-consultants.com',
      'address'=>'Islamabad, Pakistan'
    ],
    'terms'=>"1. Prices are in PKR and valid for 15 days from the date of this quotation.\n2. Delivery as per agreed lead time after a confirmed purchase order.\n3. Payment terms as agreed; advance may apply for custom items.\n4. Taxes extra as applicable unless stated otherwise.\n5. Goods are returnable only for genuine manufacturing defects.\n6. Warranty as per manufacturer terms where applicable.",
    'notes'=>'Thank you for the opportunity. We look forward to serving you.',
    'letterTopMm'=>50,
    'letterBottomMm'=>28
  ];
  $ins->execute(['meta','settings',json_encode($settings)]);
}
