<?php
// 4M Business Manager — status / health check (SQLite auto-initialises; no setup needed)
require __DIR__.'/lib.php';
$ok = false; $err = ''; $counts = [];
try{
  ensure_init();
  $pdo = pdo_db();
  foreach(['users','items','quotations','visits','finance','stockmoves','activity'] as $c){
    $st = $pdo->prepare("SELECT COUNT(*) AS n FROM records WHERE coll=?"); $st->execute([$c]);
    $counts[$c] = (int)$st->fetch()['n'];
  }
  $ok = true;
}catch(Exception $e){ $err = $e->getMessage(); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>4M Business Manager — Status</title>
<style>
body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#12262B;color:#12262B;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.card{background:#fff;border-radius:18px;max-width:440px;width:100%;padding:30px 28px;box-shadow:0 30px 60px -20px rgba(0,0,0,.5)}
h1{font-size:20px;margin:0 0 10px}
.ok{background:#E6F4EC;color:#1F9254;padding:12px 14px;border-radius:9px;font-size:14px;line-height:1.5}
.err{background:#FDECE7;color:#C62F2F;padding:12px 14px;border-radius:9px;font-size:13px;line-height:1.5}
table{width:100%;border-collapse:collapse;margin:14px 0;font-size:13.5px}
td{padding:6px 4px;border-bottom:1px solid #E2E9EC}
td:last-child{text-align:right;font-weight:700}
a.btn{display:block;text-align:center;margin-top:16px;background:#0E7C7B;color:#fff;border-radius:10px;padding:12px;font-weight:700;text-decoration:none}
code{background:#F4F7F8;padding:1px 5px;border-radius:5px}
</style></head><body>
<div class="card">
<?php if($ok): ?>
  <h1>✓ Ready</h1>
  <div class="ok">The Business Manager is set up and running on your server. No configuration needed — the database is built in.</div>
  <table>
    <?php foreach($counts as $k=>$n): ?><tr><td><?php echo htmlspecialchars(ucfirst($k)); ?></td><td><?php echo $n; ?></td></tr><?php endforeach; ?>
  </table>
  <div style="font-size:12.5px;color:#51646B">First login: <code>admin</code> / <code>admin123</code> — change it under Users.</div>
  <a class="btn" href="./">Open the Business Manager →</a>
<?php else: ?>
  <h1>Setup problem</h1>
  <div class="err">The app could not create its database file. This usually means PHP's SQLite extension is off or the <code>staff/</code> folder is not writable.<br><br><?php echo htmlspecialchars($err); ?></div>
<?php endif; ?>
</div></body></html>
