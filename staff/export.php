<?php
// 4M Business Manager — full data export for automated backups.
// The access key is generated on the server on first run and stored in the
// web-blocked data/ folder. It is never committed to the code repository.
require __DIR__.'/lib.php';

$keyFile = db_dir().'/backup.key';
if(!is_dir(db_dir())){ @mkdir(db_dir(), 0755, true); @file_put_contents(db_dir().'/.htaccess', "Require all denied\nDeny from all\n"); }
if(!is_file($keyFile)){ @file_put_contents($keyFile, bin2hex(random_bytes(24))); @chmod($keyFile, 0600); }
$KEY = trim((string)@file_get_contents($keyFile));

if($KEY === '' || !isset($_GET['key']) || !hash_equals($KEY, (string)$_GET['key'])){
  http_response_code(403); header('Content-Type: text/plain'); echo 'Forbidden'; exit;
}

try{ ensure_init(); }catch(Exception $e){ http_response_code(500); echo 'init_failed'; exit; }
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="4M-Business-Manager-backup-'.date('Y-m-d').'.json"');
$pdo = pdo_db();
$out = ['app'=>'4M Business Manager','exportedAt'=>date('c'),'data'=>[]];
foreach(['users','items','quotations','visits','finance','stockmoves','activity','customers','meta'] as $c){
  $st = $pdo->prepare("SELECT data FROM records WHERE coll=? ORDER BY updated_at ASC"); $st->execute([$c]);
  $rows = []; foreach($st as $r){ $rows[] = json_decode($r['data'], true); }
  $out['data'][$c] = $rows;
}
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
