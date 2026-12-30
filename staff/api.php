<?php
// 4M Business Manager — JSON API (PHP + SQLite)
require __DIR__.'/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

try{ ensure_init(); }
catch(Exception $e){ http_response_code(500); echo json_encode(['ok'=>false,'error'=>'db_init_failed']); exit; }

session_name('fourm_bm');
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>$secure]);
session_start();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$in = json_decode(file_get_contents('php://input'), true);
if(!is_array($in)) $in = [];
$COLLS = ['users','items','quotations','visits','finance','stockmoves','activity','customers'];

function recById($coll,$id){ $st=pdo_db()->prepare("SELECT data FROM records WHERE coll=? AND rid=?"); $st->execute([$coll,$id]); $r=$st->fetch(); return $r ? json_decode($r['data'],true) : null; }
function collAll($coll){ $st=pdo_db()->prepare("SELECT data FROM records WHERE coll=? ORDER BY updated_at ASC"); $st->execute([$coll]); $out=[]; foreach($st as $row){ $out[]=json_decode($row['data'],true); } return $out; }
function putRec($coll,$rec){ $st=pdo_db()->prepare("INSERT INTO records(coll,rid,data,updated_at) VALUES(?,?,?,datetime('now')) ON CONFLICT(coll,rid) DO UPDATE SET data=excluded.data, updated_at=datetime('now')"); $st->execute([$coll,$rec['id'],json_encode($rec)]); }
function delRec($coll,$id){ $st=pdo_db()->prepare("DELETE FROM records WHERE coll=? AND rid=?"); $st->execute([$coll,$id]); }
function currentUser(){ if(empty($_SESSION['uid'])) return null; return recById('users',$_SESSION['uid']); }
function pub($u){ if(!$u) return $u; unset($u['pass_hash']); unset($u['password']); return $u; }
function canColl($u,$coll){
  if(!$u) return false;
  if($u['role']==='master') return true;
  $perms = isset($u['perms']) ? $u['perms'] : [];
  if($coll==='activity') return true;
  if($coll==='users') return false;
  if($coll==='items') return in_array('items',$perms) || in_array('stock',$perms);
  if($coll==='stockmoves') return in_array('stock',$perms);
  if($coll==='customers') return in_array('customers',$perms) || in_array('visits',$perms);
  return in_array($coll,$perms);
}
function nextCounter(){
  $pdo=pdo_db(); $pdo->beginTransaction();
  try{
    $st=$pdo->prepare("SELECT data FROM records WHERE coll='meta' AND rid='app'"); $st->execute(); $r=$st->fetch();
    $c = $r ? json_decode($r['data'],true) : ['id'=>'app','counter'=>1002];
    $c['counter'] = (isset($c['counter']) ? $c['counter'] : 1002) + 1;
    $pdo->prepare("INSERT INTO records(coll,rid,data,updated_at) VALUES('meta','app',?,datetime('now')) ON CONFLICT(coll,rid) DO UPDATE SET data=excluded.data")->execute([json_encode($c)]);
    $pdo->commit(); return $c['counter'];
  }catch(Exception $e){ $pdo->rollBack(); throw $e; }
}

try{
  if($action==='login'){
    $un = strtolower(trim(isset($in['username'])?$in['username']:''));
    $pw = (string)(isset($in['password'])?$in['password']:'');
    $found=null; foreach(collAll('users') as $u){ if(strtolower(isset($u['username'])?$u['username']:'')===$un){ $found=$u; break; } }
    if(!$found || empty($found['pass_hash']) || !password_verify($pw,$found['pass_hash'])){ echo json_encode(['ok'=>false,'error'=>'bad_login']); exit; }
    session_regenerate_id(true); $_SESSION['uid']=$found['id'];
    echo json_encode(['ok'=>true,'user'=>pub($found)]); exit;
  }
  if($action==='me'){ $u=currentUser(); echo json_encode(['ok'=>!!$u,'user'=>pub($u)]); exit; }
  if($action==='logout'){ $_SESSION=[]; @session_destroy(); echo json_encode(['ok'=>true]); exit; }

  if($action==='catalog'){ // public, no auth — for the website product section (no prices)
    $out=[];
    foreach(collAll('items') as $it){
      $out[]=[
        'name'=>isset($it['name'])?$it['name']:'',
        'category'=>isset($it['category'])?$it['category']:'',
        'unit'=>isset($it['unit'])?$it['unit']:'',
        'image'=>isset($it['image'])?$it['image']:'',
        'description'=>isset($it['description'])?$it['description']:''
      ];
    }
    echo json_encode(['ok'=>true,'items'=>$out]); exit;
  }

  $u=currentUser();
  if(!$u){ echo json_encode(['ok'=>false,'auth'=>false]); exit; }

  if($action==='all'){
    $data=[];
    foreach($COLLS as $c){ $rows=collAll($c); if($c==='users'){ $rows=array_map('pub',$rows); } $data[$c]=array_values($rows); }
    if($u['role']!=='master'){
      $data['visits'] = array_values(array_filter($data['visits'], function($v) use($u){ return isset($v['byId']) && $v['byId']===$u['id']; }));
    }
    $meta=recById('meta','app'); $data['counter']= $meta && isset($meta['counter']) ? $meta['counter'] : 1002;
    $data['settings'] = recById('meta','settings');
    echo json_encode(['ok'=>true,'data'=>$data]); exit;
  }
  if($action==='save'){
    $coll = isset($in['coll'])?$in['coll']:''; $rec = isset($in['record'])?$in['record']:null;
    if(!in_array($coll,$COLLS) || !is_array($rec) || empty($rec['id'])){ echo json_encode(['ok'=>false,'error'=>'bad_input']); exit; }
    if(!canColl($u,$coll)){ echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; }
    if($coll==='users'){
      $existing = recById('users',$rec['id']);
      if(isset($rec['password']) && $rec['password']!==''){ $rec['pass_hash']=password_hash($rec['password'],PASSWORD_DEFAULT); }
      else if($existing && isset($existing['pass_hash'])){ $rec['pass_hash']=$existing['pass_hash']; }
      unset($rec['password']);
      if($existing && (isset($existing['role'])?$existing['role']:'')==='master'){ $rec['role']='master'; }
      else { $rec['role']= isset($rec['role'])?$rec['role']:'employee'; }
    }
    if($coll==='quotations' && empty($rec['number'])){ $rec['number']='4M-Q-'.nextCounter(); }
    if($coll==='activity'){ $rec['by']=$u['name']; $rec['role']=$u['role']; if(empty($rec['ts'])) $rec['ts']=date('c'); }
    if($coll==='visits'){
      $existing = recById('visits',$rec['id']);
      if($existing && $u['role']!=='master' && (isset($existing['byId'])?$existing['byId']:'')!==$u['id']){ echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; }
      if(!$existing){ $rec['byId']=$u['id']; $rec['by']=$u['name']; }
    }
    if($coll==='customers'){
      $existing = recById('customers',$rec['id']);
      if(!$existing){ $rec['byId']=$u['id']; $rec['by']=$u['name']; }
    }
    putRec($coll,$rec);
    $out=$rec; if($coll==='users') $out=pub($out);
    echo json_encode(['ok'=>true,'record'=>$out]); exit;
  }
  if($action==='delete'){
    $coll = isset($in['coll'])?$in['coll']:''; $id = isset($in['id'])?$in['id']:'';
    if(!in_array($coll,$COLLS) || !$id){ echo json_encode(['ok'=>false,'error'=>'bad_input']); exit; }
    if(!canColl($u,$coll)){ echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; }
    if($coll==='users'){ $t=recById('users',$id); if($t && (isset($t['role'])?$t['role']:'')==='master'){ echo json_encode(['ok'=>false,'error'=>'cannot_delete_master']); exit; } }
    if($coll==='visits' && $u['role']!=='master'){ $t=recById('visits',$id); if($t && (isset($t['byId'])?$t['byId']:'')!==$u['id']){ echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; } }
    delRec($coll,$id);
    echo json_encode(['ok'=>true]); exit;
  }
  if($action==='savesettings'){
    if($u['role']!=='master'){ echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; }
    $s = isset($in['settings'])?$in['settings']:null;
    if(!is_array($s)){ echo json_encode(['ok'=>false,'error'=>'bad_input']); exit; }
    $s['id']='settings';
    pdo_db()->prepare("INSERT INTO records(coll,rid,data,updated_at) VALUES('meta','settings',?,datetime('now')) ON CONFLICT(coll,rid) DO UPDATE SET data=excluded.data, updated_at=datetime('now')")->execute([json_encode($s)]);
    echo json_encode(['ok'=>true,'settings'=>$s]); exit;
  }
  if($action==='potential'){ // demo trial sign-ups (potential customers) — master only
    if($u['role']!=='master'){ echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; }
    $dbf = __DIR__.'/../demos/data/demo.sqlite';
    $empty=['ok'=>true,'leads'=>[],'stats'=>['total'=>0,'active'=>0,'pending'=>0,'cartItems'=>0]];
    if(!file_exists($dbf)){ echo json_encode($empty); exit; }
    try{
      $pdo2=new PDO('sqlite:'.$dbf);
      $pdo2->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
      $pdo2->exec('PRAGMA busy_timeout=3000');
      $rows=$pdo2->query('SELECT id,email,data,created_at FROM leads ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }catch(Exception $e){ echo json_encode($empty); exit; }
    $leads=[]; $active=0; $pending=0; $cart=0;
    foreach($rows as $r){
      $d=json_decode($r['data'],true); if(!is_array($d)) $d=[];
      $d['id']=(int)$r['id']; $d['email']=$r['email']; $d['created_at']=$r['created_at'];
      $dl=0; if(!empty($d['trialEnds'])){ $dl=(int)ceil((strtotime($d['trialEnds'])-time())/86400); if($dl<0)$dl=0; }
      $d['daysLeft']=$dl;
      $stv=isset($d['status'])?$d['status']:'';
      if($stv==='active' && $dl>0) $active++;
      if($stv==='pending') $pending++;
      $cart += count(isset($d['cart'])&&is_array($d['cart'])?$d['cart']:[]);
      $leads[]=$d;
    }
    echo json_encode(['ok'=>true,'leads'=>$leads,'stats'=>['total'=>count($leads),'active'=>$active,'pending'=>$pending,'cartItems'=>$cart]]); exit;
  }

  echo json_encode(['ok'=>false,'error'=>'unknown_action']);
}catch(Exception $e){ http_response_code(500); echo json_encode(['ok'=>false,'error'=>'server_error']); }
