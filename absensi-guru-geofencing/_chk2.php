<?php
$pdo=new PDO('mysql:host=127.0.0.1;dbname=absensi_geofencing','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
echo implode(',', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
