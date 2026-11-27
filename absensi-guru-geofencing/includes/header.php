<?php
$user = current_user();
$pageTitle = $pageTitle ?? 'Sistem Absensi Guru';
$active = $active ?? '';
$role = $user['role'] ?? '';
$menus = [
  'admin' => [
    ['key'=>'dashboard','label'=>'Dashboard','icon'=>'fa-gauge','href'=>BASE_URL.'/admin/index.php'],
    ['key'=>'guru','label'=>'Data Guru','icon'=>'fa-users','href'=>BASE_URL.'/admin/guru.php'],
    ['key'=>'sekolah','label'=>'Lokasi Sekolah','icon'=>'fa-location-dot','href'=>BASE_URL.'/admin/sekolah.php'],
    ['key'=>'jadwal','label'=>'Jam Kerja','icon'=>'fa-clock','href'=>BASE_URL.'/admin/jadwal.php'],
    ['key'=>'absensi','label'=>'Data Absensi','icon'=>'fa-clipboard-list','href'=>BASE_URL.'/admin/absensi.php'],
    ['key'=>'laporan','label'=>'Laporan','icon'=>'fa-file-lines','href'=>BASE_URL.'/admin/laporan.php'],
  ],
  'guru' => [
    ['key'=>'dashboard','label'=>'Dashboard','icon'=>'fa-gauge','href'=>BASE_URL.'/guru/index.php'],
    ['key'=>'absensi','label'=>'Absensi','icon'=>'fa-fingerprint','href'=>BASE_URL.'/guru/absensi.php'],
    ['key'=>'riwayat','label'=>'Riwayat','icon'=>'fa-clock-rotate-left','href'=>BASE_URL.'/guru/riwayat.php'],
  ],
  'kepala_sekolah' => [
    ['key'=>'dashboard','label'=>'Dashboard','icon'=>'fa-gauge','href'=>BASE_URL.'/kepsek/index.php'],
    ['key'=>'absensi','label'=>'Data Absensi','icon'=>'fa-clipboard-list','href'=>BASE_URL.'/kepsek/absensi.php'],
    ['key'=>'laporan','label'=>'Laporan','icon'=>'fa-file-lines','href'=>BASE_URL.'/kepsek/laporan.php'],
  ],
];
$roleLabel = ['admin'=>'Administrator','guru'=>'Guru','kepala_sekolah'=>'Kepala Sekolah'][$role] ?? '';
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head><body>
<div class="app-shell">
<aside class="sidebar" id="sidebar">
  <div class="brand"><div class="brand-icon"><i class="fa-solid fa-location-crosshairs"></i></div>
    <div><div class="brand-title">Absensi Guru</div><div class="brand-sub">Geofencing System</div></div></div>
  <nav class="menu">
    <?php foreach (($menus[$role] ?? []) as $m): ?>
      <a href="<?= e($m['href']) ?>" class="menu-item <?= $active===$m['key']?'active':'' ?>">
        <i class="fa-solid <?= e($m['icon']) ?>"></i><span><?= e($m['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <div class="user-chip"><div class="avatar"><?= strtoupper(substr($user['nama'] ?? 'U',0,1)) ?></div>
      <div><div class="user-name"><?= e($user['nama'] ?? '') ?></div><div class="user-role"><?= e($roleLabel) ?></div></div></div>
    <a href="<?= BASE_URL ?>/logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </div>
</aside>
<main class="main">
  <header class="topbar">
    <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
    <div><h1 class="page-title"><?= e($pageTitle) ?></h1><p class="page-sub"><?= date('l, d F Y') ?> • Asia/Jakarta</p></div>
    <div class="topbar-right"><span class="pill-role"><?= e($roleLabel) ?></span></div>
  </header>
  <section class="content">
