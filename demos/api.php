<?php
// 4M Digital Factory — demo/trial API (prospect-facing only; master/leads live in /staff)
require __DIR__.'/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$pdo = df_pdo(); df_init($pdo);

$action = $_GET['action'] ?? '';
$raw = file_get_contents('php://input');
$body = json_decode($raw, true); if(!is_array($body)) $body = [];
$token = $body['token'] ?? ($_GET['token'] ?? '');

function out($x){ echo json_encode($x); exit; }
function rid(){ return bin2hex(random_bytes(16)); }
function days_left($d){ if(empty($d['trialEnds'])) return 0; return max(0,(int)ceil((strtotime($d['trialEnds'])-time())/86400)); }
function pub($row){
  $d = json_decode($row['data'], true) ?: [];
  $d['id']=(int)$row['id']; $d['email']=$row['email']; $d['created_at']=$row['created_at']; $d['daysLeft']=days_left($d);
  return $d;
}
function lead_by_token($pdo,$t){ if(!$t) return null; $s=$pdo->prepare('SELECT * FROM leads WHERE token=?'); $s->execute([$t]); return $s->fetch(PDO::FETCH_ASSOC) ?: null; }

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
  out(['ok'=>true,'token'=>$tok,'lead'=>pub(lead_by_token($pdo,$tok))]);
}

if($action==='approve'){
  $row=lead_by_token($pdo,$token); if(!$row) out(['ok'=>false,'error'=>'Session not found']);
  $d=json_decode($row['data'],true) ?: [];
  $d['status']='active';
  if(empty($d['trialEnds'])) $d['trialEnds']=gmdate('c', time()+7*86400);
  $pdo->prepare('UPDATE leads SET data=?, updated_at=? WHERE id=?')->execute([json_encode($d),gmdate('c'),$row['id']]);
  $row['data']=json_encode($d);
  out(['ok'=>true,'lead'=>pub($row)]);
}

if($action==='login'){
  $email = strtolower(trim($body['email'] ?? $body['user'] ?? ''));
  $pass  = (string)($body['password'] ?? '');
  $s=$pdo->prepare('SELECT * FROM leads WHERE email=?'); $s->execute([$email]);
  $row=$s->fetch(PDO::FETCH_ASSOC);
  if($row && password_verify($pass, $row['pass'])) out(['ok'=>true,'role'=>'trial','token'=>$row['token'],'lead'=>pub($row)]);
  out(['ok'=>false,'error'=>'Incorrect email or password.']);
}

if($action==='reset'){ // self-service password reset (no email server configured)
  $email = strtolower(trim($body['email'] ?? ''));
  $pass  = (string)($body['password'] ?? '');
  if($email==='' || strlen($pass)<4) out(['ok'=>false,'error'=>'Enter your email and a new password (4+ characters).']);
  $s=$pdo->prepare('SELECT * FROM leads WHERE email=?'); $s->execute([$email]);
  $row=$s->fetch(PDO::FETCH_ASSOC);
  if(!$row) out(['ok'=>false,'error'=>'No trial account with that email.']);
  $pdo->prepare('UPDATE leads SET pass=?, updated_at=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),gmdate('c'),$row['id']]);
  out(['ok'=>true]);
}

if($action==='me'){
  $row=lead_by_token($pdo,$token);
  if($row) out(['ok'=>true,'role'=>'trial','lead'=>pub($row)]);
  out(['ok'=>false]);
}

if($action==='cart'){
  $row=lead_by_token($pdo,$token); if(!$row) out(['ok'=>false,'error'=>'Session not found']);
  $d=json_decode($row['data'],true) ?: [];
  $d['cart']=array_values((array)($body['cart']??[]));
  $pdo->prepare('UPDATE leads SET data=?, updated_at=? WHERE id=?')->execute([json_encode($d),gmdate('c'),$row['id']]);
  $row['data']=json_encode($d);
  out(['ok'=>true,'lead'=>pub($row)]);
}

if($action==='logout'){ out(['ok'=>true]); }

out(['ok'=>false,'error'=>'Unknown action']);

} catch(Throwable $e){
  http_response_code(500);
  out(['ok'=>false,'error'=>'Server error: '.$e->getMessage()]);
}
