<?php require 'inc.php';$u=need();
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$r=q("SELECT password_hash FROM users WHERE id=?",[$u['id']])->fetch();$n=$_POST['new'];
 if(!password_verify($_POST['old'],$r['password_hash']))flash('Password lama salah',false);
 elseif($n!==$_POST['conf'])flash('Konfirmasi password tidak sama',false);
 elseif($n===$_POST['old'])flash('Password baru tidak boleh sama dengan yang lama',false);
 elseif($m=pw_ok($n,$u['username']))flash($m,false);
 else{q("UPDATE users SET password_hash=?,must_change=0 WHERE id=?",[password_hash($n,PASSWORD_DEFAULT),$u['id']]);hist($u['id'],$u['username'],'PASSWORD','Ganti password');flash('Password berhasil diganti ✔');if(!empty($u['mc'])){$_SESSION['u']['mc']=0;header('Location: /dashboard.php');exit;}}
 header('Location: /system.php');exit;}
head('System');if(!empty($u['mc']))echo '<div class="msg er">⚠ Anda wajib mengganti password sebelum dapat menggunakan aplikasi.</div>';?>
<h2>System</h2><p class="mut">Pengaturan keamanan akun</p>
<div class="grid sg"><div class="card"><h3>🔐 Ganti Password</h3><form method="post" id="pf"><input type="hidden" name="t" value="<?=csrf()?>">
<label>Password lama</label><div class="pw"><input type="password" name="old" required><i onclick="vw(this)">👁</i></div>
<label>Password baru</label><div class="pw"><input type="password" name="new" id="np" required autocomplete="new-password"><i onclick="vw(this)">👁</i></div>
<div class="bar"><span id="bf"></span></div><small id="bl" class="mut">Kekuatan password</small>
<label>Ulangi password baru</label><div class="pw"><input type="password" name="conf" id="cp" required autocomplete="new-password"><i onclick="vw(this)">👁</i></div><small id="mt"></small>
<button id="sb" disabled style="margin-top:14px;width:100%">Update Password</button></form></div>
<div class="card"><h3>✅ Syarat Password</h3><ul class="rl" id="rl"><li data-r="len">Minimal 8 karakter</li><li data-r="up">Huruf besar (A-Z)</li><li data-r="lo">Huruf kecil (a-z)</li><li data-r="dg">Angka (0-9)</li><li data-r="sp">Karakter spesial (!@#$%^&*)</li><li data-r="nu">Tidak mengandung username</li></ul><p class="mut">Tips: gunakan frasa panjang yang unik dan jangan pakai ulang password dari layanan lain.</p></div></div>
<script>
const un=<?=json_encode(strtolower($u['username']))?>,np=document.getElementById('np'),cp=document.getElementById('cp'),sb=document.getElementById('sb');
function vw(e){const i=e.previousElementSibling;i.type=i.type==='password'?'text':'password'}
function ck(){const p=np.value,t={len:p.length>=8,up:/[A-Z]/.test(p),lo:/[a-z]/.test(p),dg:/\d/.test(p),sp:/[^A-Za-z0-9]/.test(p),nu:p&&!p.toLowerCase().includes(un)};
 let s=0;document.querySelectorAll('#rl li').forEach(l=>{const o=t[l.dataset.r];l.className=o?'y':'';if(o)s++});
 if(p.length>=12&&s==6)s=7;const c=['#ff4d6d','#ff4d6d','#ff4d6d','#ff9f43','#ff9f43','#feca57','#00dc96','#00d4ff'],n=['','Sangat lemah','Lemah','Lemah','Cukup','Sedang','Kuat','Sangat kuat'];
 const b=document.getElementById('bf');b.style.width=(p?s/7*100:0)+'%';b.style.background=c[s];document.getElementById('bl').textContent=p?n[s]:'Kekuatan password';
 const m=cp.value&&cp.value===p;document.getElementById('mt').textContent=cp.value?(m?'✔ Cocok':'✘ Tidak cocok'):'';
 sb.disabled=!(s>=6&&m)}
np.oninput=cp.oninput=ck;
</script><?php foot();
