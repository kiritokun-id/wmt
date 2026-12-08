<?php require 'inc.php';$u=need();$a=$u['role']==='admin';
function do_sync(){set_time_limit(180);
 $r=['t'=>date('Y-m-d H:i:s'),'ok'=>false,'add'=>0,'del'=>0,'keep'=>0,'msg'=>''];
 if(!cf_ready()){$r['msg']='Cloudflare belum dikonfigurasi / nonaktif';return $r;}
 [$lid,$e]=cf_list_id();if(!$lid){$r['msg']=cf_err($e);return $r;}
 $it=cf_items($lid);if(empty($it['success'])){$r['msg']=cf_err($it);return $r;}
 $want=[];foreach(q("SELECT DISTINCT ip FROM whitelist WHERE org_id=?",[oid()]) as $x)$want[$x['ip']]=1;foreach(q("SELECT cidr FROM subnets WHERE org_id=?",[oid()]) as $x)$want[$x['cidr']]=1;
 $have=[];$del=[];
 foreach($it['result'] as $x){$n=ip_norm($x['ip']??'');if($n===false)continue;
  if(strpos($x['comment']??'','WMT')===0){if(isset($want[$n])&&!isset($have[$n]))$have[$n]=1;else $del[]=['id'=>$x['id']];}
  elseif(!isset($have[$n]))$have[$n]=2;}
 $add=[];foreach($want as $k=>$_)if(!isset($have[$k]))$add[]=['ip'=>$k,'comment'=>'WMT'];
 foreach(array_chunk($del,100) as $c){$x=cf_op(cfreq('DELETE',cf_acc()."/rules/lists/$lid/items",['items'=>$c]));if(empty($x['success'])){$r['msg']='Gagal hapus: '.cf_err($x);return $r;}$r['del']+=count($c);}
 foreach(array_chunk($add,100) as $c){$x=cf_op(cfreq('POST',cf_acc()."/rules/lists/$lid/items",$c));if(empty($x['success'])){$r['msg']='Gagal tambah: '.cf_err($x);return $r;}$r['add']+=count($c);}
 $r['keep']=count($want)-count($add);q("UPDATE whitelist SET cf_rule_id='ok' WHERE org_id=?",[oid()]);q("UPDATE subnets SET synced='ok' WHERE org_id=?",[oid()]);$r['ok']=true;return $r;}
if($a&&$_SERVER['REQUEST_METHOD']==='POST'){chk();$r=do_sync();$r['by']=$u['username'];cfg_set('last_sync',json_encode($r));
 hist($u['id'],$u['username'],'SYNC',$r['ok']?"+{$r['add']} ditambah, -{$r['del']} dihapus, {$r['keep']} sudah sesuai":'GAGAL: '.$r['msg']);
 flash($r['ok']?'Sinkronisasi selesai':'Sinkronisasi gagal: '.$r['msg'],$r['ok']);header('Location: /sync.php');exit;}
$l=json_decode(cfg('last_sync')?:'null',true);
head('Synchronize');?>
<h2>Synchronize</h2><p class="mut">Menyamakan whitelist di database WMT ke Cloudflare List (item dengan comment <code>WMT</code>)</p>
<div class="card"><div class="grid wg">
<div class="wd"><small>Status Sync Terakhir</small><?php if(!$l)echo '<span class="pill wn">Belum pernah sync</span>';else echo $l['ok']?'<span class="pill okp">● Berhasil</span>':'<span class="pill off2">✘ Gagal</span>';?></div>
<div class="wd"><small>Waktu</small><b class="mid"><?=h($l['t']??'-')?></b><small>oleh <?=h($l['by']??'-')?></small></div>
<div class="wd"><small>Hasil</small><b class="mid"><?php if($l&&$l['ok'])echo '+'.(int)$l['add'].' ditambah · −'.(int)$l['del'].' dihapus · '.(int)$l['keep'].' sesuai';else echo h($l['msg']??'-');?></b></div></div>
<?php if($a):?><form method="post" style="margin-top:20px" onsubmit="return confirm('Sinkronkan seluruh whitelist database ke Cloudflare sekarang?')"><input type="hidden" name="t" value="<?=csrf()?>"><button <?=cf_ready()?'':'disabled'?>>⟳ Sync Now</button><?=cf_ready()?'':' <small class="mut">Cloudflare belum dikonfigurasi (menu Configuration)</small>'?></form><?php endif;?></div>
<?php $all=[];
foreach(q("SELECT w.ip,u.username o,w.cf_rule_id s FROM whitelist w JOIN users u ON u.id=w.user_id WHERE w.org_id=?",[oid()])->fetchAll() as $x){$all[$x['ip']]['o'][]=$x['o'];$all[$x['ip']]['s']=!empty($all[$x['ip']]['s'])||$x['s']==='ok';}
foreach(q("SELECT cidr ip,COALESCE(NULLIF(note,''),'subnet') o,synced s FROM subnets WHERE org_id=?",[oid()])->fetchAll() as $x){$all[$x['ip']]['o'][]='Subnet: '.$x['o'];$all[$x['ip']]['s']=!empty($all[$x['ip']]['s'])||$x['s']==='ok';}
uksort($all,fn($a,$b)=>strcmp((string)@inet_pton(explode('/',$a)[0]),(string)@inet_pton(explode('/',$b)[0])));?>
<div class="card"><h3>Daftar IP Whitelist di Database <span class="tag"><?=count($all)?></span></h3><p class="mut">Seluruh IP / subnet unik yang disinkronkan ke Cloudflare saat Sync Now.</p>
<table><tr><th>#</th><th>IP / Subnet</th><th>Versi</th><th>Pemilik</th><th>Status CF</th></tr>
<?php $i=0;foreach($all as $ip=>$d){$i++;echo '<tr><td>'.$i.'</td><td class="nw"><code>'.h($ip).'</code></td><td class="nw"><span class="pill v">'.(strpos($ip,':')!==false?'IPv6':'IPv4').(strpos($ip,'/')!==false?' · Subnet':'').'</span></td><td>'.h(implode(', ',$d['o'])).'</td><td class="nw">'.($d['s']?'<span class="pill okp">Tersinkron</span>':'<span class="pill wn">Belum</span>').'</td></tr>';}
if(!$all)echo '<tr><td colspan="5" class="mut">Belum ada whitelist di database</td></tr>';?></table></div>
<?php foot();
