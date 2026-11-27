<?php
$pdo=new PDO('mysql:host=127.0.0.1','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$sql=file_get_contents('C:/Users/dimas/Downloads/absensi-guru-geofencing/schema.sql');
$pdo->exec($sql);
echo "OK";
