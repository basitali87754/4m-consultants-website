<?php
// 4M Digital Factory — demo/trial backend (isolated SQLite)
function df_dir(){ return __DIR__.'/data'; }
function df_path(){ return df_dir().'/demo.sqlite'; }
function df_pdo(){
  $dir=df_dir();
  if(!is_dir($dir)){ @mkdir($dir,0755,true); }
  $ht=$dir.'/.htaccess';
  if(!file_exists($ht)){ @file_put_contents($ht,"Require all denied\nDeny from all\n"); }
  $pdo=new PDO('sqlite:'.df_path());
  $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
  $pdo->exec('PRAGMA journal_mode=WAL');
  $pdo->exec('PRAGMA busy_timeout=4000');
  return $pdo;
}
function df_init($pdo){
  $pdo->exec('CREATE TABLE IF NOT EXISTS leads (id INTEGER PRIMARY KEY AUTOINCREMENT, token TEXT, email TEXT UNIQUE, pass TEXT, data LONGTEXT, created_at TEXT, updated_at TEXT)');
  $pdo->exec('CREATE TABLE IF NOT EXISTS sessions (token TEXT PRIMARY KEY, kind TEXT, expires INTEGER)');
}
