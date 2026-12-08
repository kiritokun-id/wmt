<?php require 'inc.php';
if(me()){header('Location: /dashboard.php');exit;}
$e='';if($_SERVER['REQUEST_METHOD']==='POST'){chk();$r=q("SELECT * FROM users WHERE username=?",[$_POST['username']??''])->fetch();
 if($r&&!$r['active']&&password_verify($_POST['password']??'',$r['password_hash']))$e='Akun dinonaktifkan, hubungi admin';elseif($r&&password_verify($_POST['password']??'',$r['password_hash'])){session_regenerate_id(true);$_SESSION['u']=['id'=>$r['id'],'username'=>$r['username'],'role'=>$r['role'],'mc'=>(int)$r['must_change'],'org'=>(int)($r['org_id']??1)];hist($r['id'],$r['username'],'LOGIN',myip());header('Location: /dashboard.php');exit;}
 if(!$e)$e='Username / password salah';}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login · WMT</title><script src="/assets/theme.js?v=<?=@filemtime(__DIR__."/assets/theme.js")?>"></script><link rel="stylesheet" href="/assets/style.css?v=<?=@filemtime(__DIR__."/assets/style.css")?>"></head><body class="c"><div class="orb o1"></div><div class="orb o2"></div>
<button class="tgb fl" onclick="tg()" type="button" title="Dark / Light">◐</button><form method="post" class="card login"><h1>◈ Whitelist Management Tools</h1><p class="mut">Masuk untuk mengelola akses IP Anda</p><?php if($e)echo '<div class="msg er">'.h($e).'</div>';?>
<input type="hidden" name="t" value="<?=csrf()?>"><input name="username" placeholder="Username" required autofocus><input type="password" name="password" placeholder="Password" required><button>Masuk →</button></form></body></html>
