<?php
// 4M Digital Factory — demo/trial + leads API
require __DIR__.'/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$pdo = df_pdo(); df_init($pdo);

// ---- Owner (master) credentials: stored in data/owner.json, editable by owner ----
function owner_cfg(){
  $f = df_dir().'/owner.json';
  if(!file_exists($f)){
    $def = ['user'=>'basit','hash'=>'$2y$10$zkZTT6s8gPudkg8yAdqdk.toL26dFIERlonoEmaZHNGseID/LTCZG'];
    @file_put_contents($f, json_encode($def));
    return $def;
  }
  $c = json_decode(@file_get_contents($f), true);
  return is_array($c) ? $c : ['user'=>'basit','hash'=>''];
}

$action = $_GET['action'] ?? '';
$raw = file_get_contents('php://input');
$body = json_decode($raw, true); if(!is_array($body)) $body = [];
$token = $body['token'] ?? ($_GET['token'] ?? '');

function out($x){ echo json_encode($x); exit; }
function rid(){ return bin2hex(random_bytes(16)); }
function days_left($d){
  if(empty($d['trialEnds'])) return 0;
  return max(0, (int)ceil((strtotime($d['trialEnds']) - time())/86400));
}
function pub($row){
  $d = json_decode($row['data'], true) ?: [];
  $d['id'] = (int)$row['id'];
  $d['email'] = $row['email'];
  $d['created_at'] = $row['created_at'];
  $d['daysLeft'] = days_left($d);
  return $d;
}
function lead_by_token($pdo,$t){
  if(!$t) return null;
  $s=$pdo->prepare('SELECT * FROM leads WHERE token=?'); $s->execute([$t]);
  return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
function master_ok($pdo,$t){
  if(!$t) return false;
  $s=$pdo->prepare("SELECT token FROM sessions WHERE token=? AND kind='master' AND expires>?");
  $s->execute([$t, time()]);
  return (bool)$s->fetch();
}

try {

if($action==='signup'){
  $email = strtolower(trim($body['email'] ?? ''));
  $pass  = (string)($body['password'] ?? '');
  $company = trim($body['company'] ?? '');
  if($email==='' || strpos($email,'@')===false) out(['ok'=>false,'error'=>'Please enter a valid email.']);
  if(strlen($pass) < 4) out(['ok'=>false,'error'=>'Password must be at least 4 characters.']);
  if($company==='') out(['ok'=>false,'error'=>'Please enter your factory / company name.']);
  $s=$pdo->prepare('SELECT id FROM leads WHERE email=?'); $s->execute([$email]);
  if($s->fetch()) out(['ok'=>false,'error'=>'An account with this email already exists — please log in.']);
  $tok = rid(); $now = gmdate('c'); $ends = gmdate('c', time()+7*86400);
  $data = [
    'company'=>$company, 'contact'=>trim($body['contact']??''), 'phone'=>trim($body['phone']??''),
    'city'=>trim($body['city']??''), 'ftype'=>trim($body['ftype']??''), 'machines'=>trim($body['machines']??''),
    'interests'=>array_values((array)($body['interests']??[])), 'notes'=>trim($body['notes']??''),
    'status'=>'pending', 'trialStart'=>$now, 'trialEnds'=>$ends, 'cart'=>[]
  ];
  $s=$pdo->prepare('INSERT INTO leads (token,email,pass,data,created_at,updated_at) VALUES (?,?,?,?,?,?)');
  $s->execute([$tok,$email,password_hash($pass,PASSWORD_DEFAULT),json_encode($data),$now,$now]);
  $row=lead_by_token($pdo,$tok);
  out(['ok'=>true,'token'=>$tok,'lead'=>pub($row)]);
}

if($action==='approve'){
  $row=lead_by_token($pdo,$token); if(!$row) out(['ok'=>false,'error'=>'Session not found']);
  $d=json_decode($row['data'],true) ?: [];
  $d['status']='active';
  if(empty($d['trialEnds'])) $d['trialEnds']=gmdate('c', time()+7*86400);
  $s=$pdo->prepare('UPDATE leads SET data=?, updated_at=? WHERE id=?');
  $s->execute([json_encode($d),gmdate('c'),$row['id']]);
  $row['data']=json_encode($d);
  out(['ok'=>true,'lead'=>pub($row)]);
}

if($action==='login'){
  $user = strtolower(trim($body['email'] ?? $body['user'] ?? ''));
  $pass = (string)($body['password'] ?? '');
  $oc = owner_cfg();
  // owner / master login
  if($user === strtolower($oc['user']) && !empty($oc['hash']) && password_verify($pass, $oc['hash'])){
    $mt = rid();
    $s=$pdo->prepare('INSERT OR REPLACE INTO sessions (token,kind,expires) VALUES (?,?,?)');
    $s->execute([$mt,'master', time()+12*3600]);
    out(['ok'=>true,'role'=>'master','token'=>$mt,'user'=>$oc['user']]);
  }
  // trial user login
  $s=$pdo->prepare('SELECT * FROM leads WHERE email=?'); $s->execute([$user]);
  $row=$s->fetch(PDO::FETCH_ASSOC);
  if($row && password_verify($pass, $row['pass'])){
    out(['ok'=>true,'role'=>'trial','token'=>$row['token'],'lead'=>pub($row)]);
  }
  out(['ok'=>false,'error'=>'Incorrect email or password.']);
}

if($action==='me'){
  if($token && master_ok($pdo,$token)) out(['ok'=>true,'role'=>'master']);
  $row=lead_by_token($pdo,$token);
  if($row) out(['ok'=>true,'role'=>'trial','lead'=>pub($row)]);
  out(['ok'=>false]);
}

if($action==='cart'){
  $row=lead_by_token($pdo,$token); if(!$row) out(['ok'=>false,'error'=>'Session not found']);
  $d=json_decode($row['data'],true) ?: [];
  $d['cart']=array_values((array)($body['cart']??[]));
  $s=$pdo->prepare('UPDATE leads SET data=?, updated_at=? WHERE id=?');
  $s->execute([json_encode($d),gmdate('c'),$row['id']]);
  $row['data']=json_encode($d);
  out(['ok'=>true,'lead'=>pub($row)]);
}

if($action==='leads'){
  if(!master_ok($pdo,$token)) out(['ok'=>false,'error'=>'Not authorized']);
  $rows=$pdo->query('SELECT * FROM leads ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
  $leads=array_map('pub',$rows);
  $active=0; $pending=0; $cartCount=0;
  foreach($leads as $l){
    if(($l['status']??'')==='active' && $l['daysLeft']>0) $active++;
    if(($l['status']??'')==='pending') $pending++;
    $cartCount += count($l['cart']??[]);
  }
  out(['ok'=>true,'leads'=>$leads,'stats'=>['total'=>count($leads),'active'=>$active,'pending'=>$pending,'cartItems'=>$cartCount]]);
}

if($action==='logout'){
  if($token){ $s=$pdo->prepare('DELETE FROM sessions WHERE token=?'); $s->execute([$token]); }
  out(['ok'=>true]);
}

out(['ok'=>false,'error'=>'Unknown action']);

} catch(Throwable $e){
  http_response_code(500);
  out(['ok'=>false,'error'=>'Server error: '.$e->getMessage()]);
}
