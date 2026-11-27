<?php
require_once 'C:/Users/dimas/Downloads/absensi-guru-geofencing/includes/auth.php';
$_SESSION['user']=['id'=>3,'nama'=>'Budi Santoso','username'=>'guru1','email'=>'budi@sekolah.sch.id','role'=>'guru'];
// simulate inside
$_POST=[]; 
$cfg=school_settings(); $s=$cfg['sekolah'];
$dist=haversine((float)$s['latitude'],(float)$s['longitude'],(float)$s['latitude'],(float)$s['longitude']);
echo $dist<= (float)$s['radius_meter'] ? "INSIDE\n":"OUT\n";
$dist2=haversine(-6.3,106.9,(float)$s['latitude'],(float)$s['longitude']);
echo $dist2<= (float)$s['radius_meter'] ? "INSIDE\n":"OUT\n";
