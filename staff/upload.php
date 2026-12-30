<?php
// 4M Business Manager — authenticated image upload (for item photos)
require __DIR__.'/lib.php';
header('Content-Type: application/json; charset=utf-8');
session_name('fourm_bm');
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>$secure]);
session_start();

if(empty($_SESSION['uid'])){ echo json_encode(['ok'=>false,'auth'=>false]); exit; }
$st = pdo_db()->prepare("SELECT data FROM records WHERE coll='users' AND rid=?"); $st->execute([$_SESSION['uid']]);
if(!$st->fetch()){ echo json_encode(['ok'=>false,'auth'=>false]); exit; }

if(!isset($_FILES['file'])){ echo json_encode(['ok'=>false,'error'=>'no_file']); exit; }
$f = $_FILES['file'];
if($f['error'] !== UPLOAD_ERR_OK){ echo json_encode(['ok'=>false,'error'=>'upload_error']); exit; }
if($f['size'] > 5*1024*1024){ echo json_encode(['ok'=>false,'error'=>'too_large']); exit; }

$fi = new finfo(FILEINFO_MIME_TYPE); $mime = $fi->file($f['tmp_name']);
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
if(!isset($allowed[$mime])){ echo json_encode(['ok'=>false,'error'=>'bad_type']); exit; }

$dir = __DIR__.'/uploads';
if(!is_dir($dir)){
  @mkdir($dir, 0755, true);
  @file_put_contents($dir.'/.htaccess', "php_flag engine off\nAddType text/plain .php .phtml .phar\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\n");
}
$name = bin2hex(random_bytes(10)).'.'.$allowed[$mime];
if(!move_uploaded_file($f['tmp_name'], $dir.'/'.$name)){ echo json_encode(['ok'=>false,'error'=>'save_failed']); exit; }
echo json_encode(['ok'=>true,'url'=>'uploads/'.$name]);
