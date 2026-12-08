<?php require 'inc.php';$me=need(['admin','operator']);
if($_SERVER['REQUEST_METHOD']==='POST'){chk();$id=(int)($_POST['id']??0);if($id&&!q("SELECT 1 FROM subnets WHERE id=? AND org_id=?",[$id,oid()])->fetch()){flash('Data tidak ditemukan',false);header('Location: /subnet.php');exit;}
 if(($_POST['do']??'')==='del'){$r=q("SELECT cidr FROM subnets WHERE id=?",[$id])->fetch();
  if($r){q("DELETE FROM subnets WHERE id=?",[$id]);$st=cf_detach($r['cidr']);hist($me['id'],$me['username'],'SUBNET','Hapus '.$r['cidr'].' | '.$st);flash('Dihapus: '.$r['cidr'].' · '.$st);}}
 else{$v=ip_norm($_POST['cidr']??'');$note=trim($_POST['note']??'');
  if($v===false)flash('Format tidak valid. Gunakan IP atau CIDR (IPv4 /8–/32, IPv6 /12–/128)',false);
  elseif(q("SELECT id FROM subnets WHERE cidr=? AND id<>? AND org_id=?",[$v,$id,oid()])->fetch())flash("$v sudah ada di daftar",false);
  else{
   if($id){$o=q("SELECT cidr FROM subnets WHERE id=?",[$id])->fetch();
    q("UPDATE subnets SET synced=IF(cidr=?,synced,NULL),cidr=?,note=? WHERE id=?",[$v,$v,$note,$id]);
    $st=cf_attach($v);if($o&&$o['cidr']!==$v)$st.='; lama '.$o['cidr'].': '.cf_detach($o['cidr']);}
   else{q("INSERT INTO subnets(cidr,note,created_by,org_id) VALUES(?,?,?,?)",[$v,$note,$me['username'],oid()]);$st=cf_attach($v);}
   hist($me['id'],$me['username'],'SUBNET',substr(($id?'Ubah ':'Tambah ')."$v | $st",0,250));flash("Tersimpan: $v · $st");}}
 header('Location: /subnet.php');exit;}
$rows=q("SELECT * FROM subnets WHERE org_id=? ORDER BY id DESC",[oid()])->fetchAll();
head('White Subnet');?>
<div class="row" style="justify-content:space-between"><div><h2>White Subnet</h2><p class="mut">Whitelist IP / blok subnet (CIDR) · <span id="cnt"><?=count($rows)?></span> / <?=count($rows)?> ditampilkan</p></div><button onclick="om()">＋ Tambah IP / Subnet</button></div>
<div class="card"><table id="ut" class="tbl"><colgroup><col style="width:56px"><col style="width:340px"><col><col style="width:125px"><col style="width:185px"><col style="width:210px"></colgroup><thead><tr><th>ID</th><th>IP / Subnet</th><th>Keterangan</th><th>Status CF</th><th>Update</th><th></th></tr>
<tr class="fr"><th></th><th><input class="flt" placeholder="🔍 cari IP / subnet"></th><th><input class="flt" placeholder="🔍 cari keterangan"></th><th></th><th></th><th></th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr data-c="<?=h(strtolower($r['cidr']))?>" data-n="<?=h(strtolower($r['note']))?>"><td><?=$r['id']?></td><td class="nw"><code><?=h($r['cidr'])?></code></td><td><?=h($r['note']?:'-')?></td><td><?=$r['synced']==='ok'?'<span class="pill okp">Tersinkron</span>':'<span class="pill wn">Belum</span>'?></td><td class="nw"><?=h($r['updated_at'])?></td>
<td class="act"><button class="btn" onclick='om(<?=json_encode(["id"=>$r["id"],"c"=>$r["cidr"],"n"=>$r["note"]],JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>Edit</button>
<form method="post" onsubmit="return confirm('Hapus entri ini?')"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="do" value="del"><button class="danger">Hapus</button></form></td></tr><?php endforeach;?></tbody></table></div>
<dialog id="dm"><form method="post"><h3 id="dt">Tambah IP / Subnet</h3><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" id="fid" value="0">
<label>IP atau Subnet (CIDR)</label><input name="cidr" id="fc" placeholder="contoh 203.0.113.0/24 atau 203.0.113.10" required autocomplete="off"><small class="mut">IPv4 /8–/32, IPv6 /12–/128. Bit host otomatis dinormalkan.</small>
<label>Keterangan</label><input name="note" id="fn" maxlength="100" placeholder="mis. Kantor cabang Surabaya" autocomplete="off">
<div class="row" style="margin-top:18px;justify-content:flex-end"><button type="button" class="btn" onclick="dm.close()">Batal</button><button>Simpan</button></div></form></dialog>
<script>
const dm=document.getElementById('dm'),f=[...document.querySelectorAll('.flt')];
function om(d){const e=!!d;d=d||{id:0,c:'',n:''};dt.textContent=e?'Edit IP / Subnet':'Tambah IP / Subnet';fid.value=d.id;fc.value=d.c;fn.value=d.n;dm.showModal()}
function ap(){const a=f[0].value.toLowerCase(),b=f[1].value.toLowerCase();let n=0;document.querySelectorAll('#ut tbody tr').forEach(r=>{r.hidden=!(r.dataset.c.includes(a)&&r.dataset.n.includes(b));if(!r.hidden)n++});cnt.textContent=n}
f.forEach(x=>x.oninput=ap);dm.onclick=e=>{if(e.target===dm)dm.close()};
</script><?php foot();
