<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['guru']);
$pageTitle = 'Absensi Geofencing'; $active = 'absensi';
$cfg = school_settings(); $s = $cfg['sekolah']; $j = $cfg['jadwal'];
$uid = current_user()['id']; $today = today_date();
$stmt = db()->prepare("SELECT * FROM absensi WHERE user_id=? AND tanggal=?"); $stmt->execute([$uid,$today]); $att = $stmt->fetch();
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2">
  <div class="card card-pad">
    <div class="card-head"><h3>Peta Lokasi & Geofencing</h3><span class="badge info" id="gpsStatus"><i class="fa-solid fa-satellite-dish"></i> Menunggu GPS</span></div>
    <div id="map" class="map" style="height:360px"></div>
    <div class="info-list mt-2">
      <div class="info-item"><span class="k">Koordinat Anda</span><span class="v" id="userCoord">-</span></div>
      <div class="info-item"><span class="k">Jarak ke Sekolah</span><span class="v" id="userDist">-</span></div>
      <div class="info-item"><span class="k">Radius Sekolah</span><span class="v"><?= e($s['radius_meter']) ?> meter</span></div>
    </div>
    <div id="locMsg" class="status-box wait mt-2"><i class="fa-solid fa-circle-info"></i><div>Meminta izin lokasi perangkat...</div></div>
  </div>
  <div class="card card-pad">
    <div class="card-head"><h3>Form Absensi</h3><span class="muted" id="realtimeClock" style="font-weight:700;color:var(--navy)"></span></div>
    <div class="info-list mb-0">
      <div class="info-item"><span class="k">Nama</span><span class="v"><?= e(current_user()['nama']) ?></span></div>
      <div class="info-item"><span class="k">Tanggal</span><span class="v" id="realtimeDate"></span></div>
      <div class="info-item"><span class="k">Jam Masuk</span><span class="v"><?= e(substr($j['jam_masuk'],0,5)) ?></span></div>
      <div class="info-item"><span class="k">Jam Pulang</span><span class="v"><?= e(substr($j['jam_pulang'],0,5)) ?></span></div>
      <div class="info-item"><span class="k">Status Masuk</span><span class="v" id="statusMasuk"><?= e($att['jam_masuk'] ? $att['jam_masuk'].' ('.$att['status_masuk'].')' : 'Belum absen') ?></span></div>
      <div class="info-item"><span class="k">Status Pulang</span><span class="v" id="statusPulang"><?= e($att['jam_pulang'] ? $att['jam_pulang'].' ('.$att['status_pulang'].')' : 'Belum absen') ?></span></div>
    </div>
    <div class="grid grid-2 mt-2">
      <button class="btn primary" id="btnMasuk" <?= $att && $att['jam_masuk'] ? 'disabled' : '' ?>><i class="fa-solid fa-right-to-bracket"></i> Absen Masuk</button>
      <button class="btn ghost" id="btnPulang" <?= ($att && $att['jam_pulang']) || !($att && $att['jam_masuk']) ? 'disabled' : '' ?>><i class="fa-solid fa-right-from-bracket"></i> Absen Pulang</button>
    </div>
    <div id="actionMsg" class="mt-2"></div>
  </div>
</div>
<script>
const SCHOOL = {lat: <?= (float)$s['latitude'] ?>, lng: <?= (float)$s['longitude'] ?>, radius: <?= (int)$s['radius_meter'] ?>};
let userPos = null, map, userMarker, accuracyCircle;
function haversine(lat1,lon1,lat2,lon2){const R=6371000,toRad=x=>x*Math.PI/180;const dLat=toRad(lat2-lat1),dLon=toRad(lon2-lon1);const a=Math.sin(dLat/2)**2+Math.cos(toRad(lat1))*Math.cos(toRad(lat2))*Math.sin(dLon/2)**2;return 2*R*Math.atan2(Math.sqrt(a),Math.sqrt(1-a));}
function setLocMsg(ok,msg){const el=document.getElementById('locMsg');el.className='status-box '+(ok?'ok':'no');el.innerHTML='<i class="fa-solid '+(ok?'fa-circle-check':'fa-circle-xmark')+'"></i><div>'+msg+'</div>';}
function updatePos(pos){
  userPos={lat:pos.coords.latitude,lng:pos.coords.longitude,acc:pos.coords.accuracy};
  const d=haversine(userPos.lat,userPos.lng,SCHOOL.lat,SCHOOL.lng); const inside=d<=SCHOOL.radius;
  document.getElementById('userCoord').textContent=userPos.lat.toFixed(6)+', '+userPos.lng.toFixed(6);
  document.getElementById('userDist').textContent=d.toFixed(2)+' m';
  document.getElementById('gpsStatus').className='badge '+(inside?'ok':'no');
  document.getElementById('gpsStatus').innerHTML='<i class="fa-solid fa-location-dot"></i> '+(inside?'Dalam Radius':'Luar Radius');
  setLocMsg(inside, inside?`Anda berada di dalam area sekolah (${d.toFixed(1)} m).`:`Anda berada di luar area sekolah (${d.toFixed(1)} m). Absensi ditolak.`);
  const ll=[userPos.lat,userPos.lng];
  if(!userMarker){userMarker=L.marker(ll).addTo(map).bindPopup('Lokasi Anda'); accuracyCircle=L.circle(ll,{radius:userPos.acc,color:'#16a34a',fillOpacity:.08}).addTo(map);} else {userMarker.setLatLng(ll); accuracyCircle.setLatLng(ll).setRadius(userPos.acc);}
}
document.addEventListener('DOMContentLoaded',()=>{
  map=L.map('map').setView([SCHOOL.lat,SCHOOL.lng],17);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(map);
  L.marker([SCHOOL.lat,SCHOOL.lng]).addTo(map).bindPopup('Lokasi Sekolah');
  L.circle([SCHOOL.lat,SCHOOL.lng],{radius:SCHOOL.radius,color:'#1d4ed8',fillColor:'#60a5fa',fillOpacity:.15}).addTo(map);
  if(!navigator.geolocation){setLocMsg(false,'Browser tidak mendukung GPS.');return;}
  navigator.geolocation.watchPosition(updatePos, err=>setLocMsg(false,'Gagal mengakses lokasi: '+err.message), {enableHighAccuracy:true,maximumAge:10000,timeout:15000});
  async function send(type, btn){
    if(!userPos){document.getElementById('actionMsg').innerHTML='<div class="alert danger">Lokasi belum terdeteksi.</div>';return;}
    btn.disabled=true; const old=btn.innerHTML; btn.innerHTML='<i class="fa-solid fa-spinner fa-spin"></i> Proses...';
    try{
      const res=await fetch(window.BASE_URL+'/api/attendance.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({type,lat:userPos.lat,lng:userPos.lng})});
      const data=await res.json();
      document.getElementById('actionMsg').innerHTML='<div class="alert '+(data.ok?'success':'danger')+'">'+data.message+'</div>';
      if(data.ok){
        if(type==='masuk'){document.getElementById('statusMasuk').textContent=data.time+' ('+data.status+')'; document.getElementById('btnPulang').disabled=false;}
        if(type==='pulang'){document.getElementById('statusPulang').textContent=data.time+' ('+data.status+')';}
      } else { btn.disabled=false; }
    }catch(e){document.getElementById('actionMsg').innerHTML='<div class="alert danger">Terjadi kesalahan jaringan.</div>'; btn.disabled=false;}
    if(!btn.disabled || (type==='masuk' && document.getElementById('statusMasuk').textContent.includes(':'))){} else {btn.innerHTML=old;}
    if(btn.disabled) btn.innerHTML=old;
  }
  document.getElementById('btnMasuk').addEventListener('click',function(){send('masuk',this)});
  document.getElementById('btnPulang').addEventListener('click',function(){send('pulang',this)});
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>