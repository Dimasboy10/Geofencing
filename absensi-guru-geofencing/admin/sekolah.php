<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
header('Cache-Control: no-store, max-age=0');
if (isset($_GET['geocode'])) {
    header('Content-Type: application/json; charset=utf-8');
    $q = trim((string)($_GET['q'] ?? ''));
    if (strlen($q) < 4) {
        echo json_encode(['ok'=>false,'message'=>'Alamat terlalu pendek.']); exit;
    }
    if (!function_exists('geocode_fetch')) {
        function geocode_fetch($url) {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>10, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_FOLLOWLOCATION=>true, CURLOPT_USERAGENT=>'AbsensiGuruGeofencing/1.0']);
                $body = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                return ($body !== false && $code >= 200 && $code < 300) ? $body : null;
            }
            $context = stream_context_create(['http'=>['timeout'=>10,'header'=>"User-Agent: AbsensiGuruGeofencing/1.0\r\n"]]);
            $body = @file_get_contents($url, false, $context);
            return $body === false ? null : $body;
        }
        function geocode_score($feature, $q) {
            $p = $feature['properties'] ?? [];
            $value = 0;
            if (preg_match('/\b\d{5}\b/', $q, $postal) && ($p['postcode'] ?? '') === $postal[0]) $value += 4;
            if (($p['type'] ?? '') === 'street' || ($p['osm_key'] ?? '') === 'highway') $value += 2;
            if (preg_match('/(?:^|,)Jl\.?\s+([^,]+)/i', $q, $street)) {
                $needle = strtolower(trim(preg_replace('/\s+/', ' ', $street[1])));
                $hay = strtolower((string)($p['name'] ?? '') . ' ' . (string)($p['street'] ?? ''));
                if ($needle !== '' && strpos($hay, $needle) !== false) $value += 3;
            }
            return $value;
        }
        function geocode_variants($q) {
            $clean = trim(preg_replace('/\s+/', ' ', $q));
            $variants = [$clean];
            $parts = array_values(array_filter(array_map('trim', explode(',', $clean)), 'strlen'));
            if (count($parts) > 1) {
                $short = trim(preg_replace('/\s+/', ' ', $parts[0] . ' ' . $parts[1]));
                if ($short !== '' && !in_array($short, $variants, true)) $variants[] = $short;
            }
            if (preg_match('/\b(?:Jl\.?|Jalan)\s+(.+?)(?:,|$)/i', $clean, $match)) {
                $street = trim($match[1]);
            } else {
                $street = $parts[0] ?? $clean;
            }
            $street = preg_replace('/\b(?:No\.?|Nomor)\s*\d+[A-Za-z]?\b/i', ' ', $street);
            $street = preg_replace('/\b\d{5}\b/', ' ', $street);
            $street = trim(preg_replace('/\s+/', ' ', $street));
            $core = trim(preg_replace('/^(?:Jl\.?|Jalan)\s+/i', '', $street));
            $locality = $parts[1] ?? '';
            $streetLocality = trim(preg_replace('/\s+/', ' ', $core . ' ' . $locality));
            if ($streetLocality !== '' && !in_array($streetLocality, $variants, true)) $variants[] = $streetLocality;
            if ($core !== '' && !in_array($core, $variants, true)) $variants[] = $core;
            return $variants;
        }
    }
    $attempts = [];
    foreach (geocode_variants($q) as $index => $variant) {
        if ($index === 0) $attempts[] = ['name'=>'nominatim','q'=>$variant];
        $attempts[] = ['name'=>'photon','q'=>$variant];
    }
    foreach ($attempts as $attempt) {
        $query = $attempt['q'];
        if ($attempt['name'] === 'nominatim') {
            $url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=3&accept-language=id&q=' . rawurlencode($query);
        } else {
            $url = 'https://photon.komoot.io/api/?limit=5&q=' . rawurlencode($query);
        }
        $body = geocode_fetch($url);
        if ($body === null) continue;
        $data = json_decode($body, true);
        if (!is_array($data)) continue;
        if ($attempt['name'] === 'nominatim') {
            foreach ($data as $item) {
                if (!isset($item['lat'], $item['lon']) || !is_numeric($item['lat']) || !is_numeric($item['lon'])) continue;
                $lat = (float)$item['lat']; $lng = (float)$item['lon'];
                if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) continue;
                echo json_encode(['ok'=>true,'lat'=>$lat,'lng'=>$lng,'label'=>(string)($item['display_name'] ?? $query),'provider'=>'nominatim']); exit;
            }
        } else {
            $features = $data['features'] ?? [];
            if (!is_array($features)) continue;
            usort($features, function($a, $b) use ($query) {
                $sa = geocode_score($a, $query); $sb = geocode_score($b, $query);
                return $sa === $sb ? 0 : ($sa < $sb ? 1 : -1);
            });
            foreach ($features as $feature) {
                $coords = $feature['geometry']['coordinates'] ?? null;
                if (!is_array($coords) || count($coords) < 2 || !is_numeric($coords[0]) || !is_numeric($coords[1])) continue;
                $lng = (float)$coords[0]; $lat = (float)$coords[1];
                if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) continue;
                $p = $feature['properties'] ?? [];
                $label = implode(', ', array_filter([(string)($p['name'] ?? ''), (string)($p['street'] ?? ''), (string)($p['city'] ?? ''), (string)($p['state'] ?? ''), (string)($p['country'] ?? '')]));
                echo json_encode(['ok'=>true,'lat'=>$lat,'lng'=>$lng,'label'=>$label ?: $query,'provider'=>'photon']); exit;
            }
        }
    }
    echo json_encode(['ok'=>false,'message'=>'Alamat tidak ditemukan di penyedia peta.']); exit;
}
$pageTitle = 'Lokasi & Geofencing Sekolah'; $active = 'sekolah';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_sekolah'] ?? '');
    $alamat = trim($_POST['alamat_sekolah'] ?? '');
    $lat = (float)($_POST['latitude'] ?? 0);
    $lng = (float)($_POST['longitude'] ?? 0);
    $radius = max(10, (int)($_POST['radius_meter'] ?? 100));
    $pdo->prepare("UPDATE sekolah SET nama_sekolah=?, alamat_sekolah=?, latitude=?, longitude=?, radius_meter=? WHERE id=1")
        ->execute([$nama,$alamat,$lat,$lng,$radius]);
    flash('success','Pengaturan lokasi sekolah berhasil disimpan.');
    redirect('/admin/sekolah.php');
}
$s = $pdo->query("SELECT * FROM sekolah WHERE id=1")->fetch();
$success = flash('success');
include __DIR__ . '/../includes/header.php';
?>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
<div class="grid grid-2">
  <div class="card card-pad">
    <div class="card-head"><h3>Pengaturan Sekolah</h3></div>
    <form method="post" class="form-grid" id="sekolahForm">
      <label class="field full"><span>Nama Sekolah</span><input name="nama_sekolah" required value="<?= e($s['nama_sekolah']) ?>"></label>
      <label class="field full"><span>Alamat Jalan</span><input name="alamat_sekolah" id="address" autocomplete="off" placeholder="Contoh: Jl. Ahmad Yani No. 10, Kota Bandung" value="<?= e($s['alamat_sekolah']) ?>"><small class="field-hint" id="geocodeStatus">Titik peta dihitung otomatis dari alamat yang diketik.</small></label>
      <input type="hidden" name="latitude" id="lat" value="<?= e($s['latitude']) ?>">
      <input type="hidden" name="longitude" id="lng" value="<?= e($s['longitude']) ?>">
      <label class="field"><span>Radius Geofencing (meter)</span><input name="radius_meter" id="radius" type="number" min="10" required value="<?= e($s['radius_meter']) ?>"></label>
      <div class="field"><span>&nbsp;</span><button type="button" class="btn ghost full" id="useCenter"><i class="fa-solid fa-crosshairs"></i> Gunakan Pusat Peta</button></div>
      <div class="full"><button class="btn primary" type="submit"><i class="fa-solid fa-save"></i> Simpan Pengaturan</button></div>
    </form>
  </div>
  <div class="card card-pad">
    <div class="card-head"><h3>Peta Lokasi Sekolah</h3><span class="muted" style="font-size:.82rem">Titik mengikuti alamat • klik/geser peta untuk koreksi</span></div>
    <div id="map" class="map" style="height:420px"></div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  const latEl=document.getElementById('lat'), lngEl=document.getElementById('lng'), radEl=document.getElementById('radius');
  let lat=parseFloat(latEl.value), lng=parseFloat(lngEl.value), rad=parseFloat(radEl.value);
  const map=L.map('map').setView([lat,lng],17);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(map);
  let marker=L.marker([lat,lng],{draggable:true}).addTo(map);
  let circle=L.circle([lat,lng],{radius:rad,color:'#1d4ed8',fillColor:'#60a5fa',fillOpacity:.18}).addTo(map);
  function sync(latlng,r){
    latEl.value=latlng.lat.toFixed(7); lngEl.value=latlng.lng.toFixed(7);
    marker.setLatLng(latlng); circle.setLatLng(latlng); circle.setRadius(r);
  }
  map.on('click',e=>sync(e.latlng,parseFloat(radEl.value||100)));
  marker.on('dragend',e=>sync(e.target.getLatLng(),parseFloat(radEl.value||100)));
  radEl.addEventListener('input',()=>circle.setRadius(parseFloat(radEl.value||100)));
  document.getElementById('useCenter').addEventListener('click',()=>sync(map.getCenter(),parseFloat(radEl.value||100)));

  const addressEl=document.getElementById('address'), statusEl=document.getElementById('geocodeStatus');
  let geocodeTimer=null, geocodeController=null, geocodeSeq=0;
  function setStatus(text){ statusEl.textContent=text; }
  function applyLocation(latlng,message){
    sync(latlng,parseFloat(radEl.value||100));
    map.flyTo(latlng,17,{duration:.6});
    if(message) setStatus(message);
  }
  function validLatLng(lat,lng){
    if(!Number.isFinite(lat)||!Number.isFinite(lng)||lat<-90||lat>90||lng<-180||lng>180) return null;
    return L.latLng(lat,lng);
  }
  function coordFrom(value){
    const match=value.match(/^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/)
      || value.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/)
      || value.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/)
      || value.match(/[?&]q=(-?\d+(?:\.\d+)?)[, ]+(-?\d+(?:\.\d+)?)/)
      || value.match(/(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/);
    return match?validLatLng(parseFloat(match[1]),parseFloat(match[2])):null;
  }
  function normalizeQuery(raw){
    let value=raw.trim();
    if(/maps\.google\.com|goo\.gl\/maps/.test(value)){
      const q=value.match(/[?&]q=([^&]+)/);
      if(q){
        try{ value=decodeURIComponent(q[1].replace(/\+/g,' ')); }catch(error){ value=q[1]; }
      }
    }
    return value.replace(/\b[A-Z0-9]{4,8}\+[A-Z0-9]{2,5}\b/g,' ').replace(/\s+/g,' ').trim();
  }
  function queryVariants(query){
    const clean=query.replace(/\s+/g,' ').trim();
    const variants=[clean];
    const parts=clean.split(',').map(part=>part.trim()).filter(Boolean);
    if(parts.length>1){
      const short=(parts[0]+' '+parts[1]).replace(/\s+/g,' ').trim();
      if(short&&!variants.includes(short)) variants.push(short);
    }
    const match=clean.match(/\b(?:Jl\.?|Jalan)\s+(.+?)(?:,|$)/i);
    let street=(match?match[1]:(parts[0]||clean));
    street=street.replace(/\b(?:No\.?|Nomor)\s*\d+[A-Za-z]?\b/gi,' ').replace(/\b\d{5}\b/g,' ').replace(/\s+/g,' ').trim();
    const core=street.replace(/^(?:Jl\.?|Jalan)\s+/i,'').trim();
    const locality=parts[1]||'';
    const streetLocality=(core+' '+locality).replace(/\s+/g,' ').trim();
    if(streetLocality&&!variants.includes(streetLocality)) variants.push(streetLocality);
    if(core&&!variants.includes(core)) variants.push(core);
    return variants;
  }
  async function fetchJson(url,signal){
    const response=await fetch(url,{signal});
    if(!response.ok) throw new Error('HTTP '+response.status);
    return response.json();
  }
  function pickFeature(features,query){
    const postal=(query.match(/\b\d{5}\b/)||[])[0]||'';
    const street=(query.match(/(?:^|,)Jl\.?\s+([^,]+)/i)||[])[1]||'';
    const score=feature=>{
      const p=feature.properties||{}; let value=0;
      if(postal&&p.postcode===postal) value+=4;
      if(p.type==='street'||p.osm_key==='highway') value+=2;
      const hay=((p.name||'')+' '+(p.street||'')).toLowerCase();
      if(street&&hay.includes(street.toLowerCase().replace(/\s+/g,' ').trim())) value+=3;
      return value;
    };
    return features.slice().sort((a,b)=>score(b)-score(a))[0];
  }
  async function geocodeQuery(query,signal){
    const local=(window.BASE_URL||'')+'/admin/sekolah.php?geocode=1&q='+encodeURIComponent(query);
    try{
      const result=await fetchJson(local,signal);
      if(result.ok){
        const ll=validLatLng(parseFloat(result.lat),parseFloat(result.lng));
        if(ll) return {latlng:ll,label:result.label||query};
      }
    }catch(error){
      if(signal.aborted) throw error;
    }
    const nominatim='https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&accept-language=id&q='+encodeURIComponent(query);
    try{
      const items=await fetchJson(nominatim,signal);
      if(items.length){
        const item=items[0], ll=validLatLng(parseFloat(item.lat),parseFloat(item.lon));
        if(ll) return {latlng:ll,label:item.display_name||query};
      }
    }catch(error){
      if(signal.aborted) throw error;
    }
    let lastError=null;
    for(const variant of queryVariants(query)){
      try{
        const photon='https://photon.komoot.io/api/?limit=5&q='+encodeURIComponent(variant);
        const data=await fetchJson(photon,signal);
        const feature=data.features&&pickFeature(data.features,variant);
        if(feature){
          const [lng,lat]=feature.geometry.coordinates, ll=validLatLng(parseFloat(lat),parseFloat(lng));
          if(ll){
            const p=feature.properties||{};
            const label=[p.name,p.street,p.city,p.state,p.country].filter(Boolean).join(', ')||variant;
            return {latlng:ll,label};
          }
        }
      }catch(error){
        if(signal.aborted) throw error;
        lastError=error;
      }
    }
    if(lastError) throw lastError;
    return null;
  }
  async function applyAddress(){
    const raw=addressEl.value.trim();
    geocodeSeq++;
    const seq=geocodeSeq;
    if(geocodeController){ geocodeController.abort(); geocodeController=null; }
    if(raw.length<4){ setStatus('Ketik alamat jalan lengkap untuk memindahkan titik.'); return; }
    const fromCoord=coordFrom(raw);
    if(fromCoord){ applyLocation(fromCoord,`Titik diterapkan dari koordinat: ${fromCoord.lat.toFixed(7)}, ${fromCoord.lng.toFixed(7)}.`); return; }
    const query=normalizeQuery(raw);
    if(query.length<4){ setStatus('Alamat terlalu pendek setelah dibersihkan.'); return; }
    const controller=new AbortController();
    geocodeController=controller;
    setStatus('Mencari lokasi alamat...');
    try{
      const result=await geocodeQuery(query,controller.signal);
      if(seq!==geocodeSeq) return;
      if(!result){ setStatus('Alamat tidak ditemukan. Tambahkan nama kota/provinsi atau geser titik di peta.'); return; }
      const label=String(result.label).split(',').slice(0,3).join(',');
      applyLocation(result.latlng,`Titik dipindahkan ke: ${label} (${result.latlng.lat.toFixed(7)}, ${result.latlng.lng.toFixed(7)}).`);
    }catch(error){
      if(error.name==='AbortError'||seq!==geocodeSeq) return;
      setStatus('Gagal mencari lokasi. Periksa koneksi internet atau geser titik di peta.');
    }finally{
      if(seq===geocodeSeq&&geocodeController===controller) geocodeController=null;
    }
  }
  function scheduleGeocode(){
    window.clearTimeout(geocodeTimer);
    geocodeTimer=window.setTimeout(applyAddress,1000);
  }
  addressEl.addEventListener('input',scheduleGeocode);
  addressEl.addEventListener('keydown',event=>{
    if(event.key==='Enter'){ event.preventDefault(); window.clearTimeout(geocodeTimer); applyAddress(); }
  });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>