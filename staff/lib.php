<?php
// 4M Business Manager — shared helpers (never served directly)
function cfg(){
  static $c = false;
  if($c === false){ $p = __DIR__.'/config.php'; $c = is_file($p) ? (require $p) : null; }
  return $c;
}
function pdo_db(){
  static $pdo = null;
  if($pdo === null){
    $c = cfg();
    if(!$c) throw new Exception('not_installed');
    $pdo = new PDO(
      'mysql:host='.$c['host'].';dbname='.$c['db'].';charset=utf8mb4',
      $c['user'], $c['pass'],
      [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
  }
  return $pdo;
}
