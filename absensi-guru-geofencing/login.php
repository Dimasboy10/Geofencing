<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(role_home(current_user()['role']));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$user['id'],'nama'=>$user['nama'],'username'=>$user['username'],'email'=>$user['email'],'role'=>$user['role']];
        redirect(role_home($user['role']));
    }
    error_log('LOGIN_FAIL identifier=' . $login . ' reason=' . ($user ? 'password_mismatch' : 'user_not_found'));
    $error = 'Username/email atau password salah.';
}
$success = flash('success');
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Absensi Guru Geofencing</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head><body class="login-body">
<div class="login-wrap">
  <div class="login-card">
    <div class="login-brand">
      <div class="brand-icon lg"><i class="fa-solid fa-location-crosshairs"></i></div>
      <div>
        <h1>Sistem Informasi Absensi Guru</h1>
        <p>Berbasis Geofencing • Akurat & Terverifikasi Lokasi</p>
      </div>
    </div>
    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
      <label class="field"><span>Username atau Email</span>
        <div class="input-icon"><i class="fa-regular fa-user"></i><input type="text" name="login" required placeholder="Masukkan username/email" value="<?= e($_POST['login'] ?? '') ?>"></div>
      </label>
      <label class="field"><span>Password</span>
        <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="password" required placeholder="Masukkan password"></div>
      </label>
      <button class="btn primary full" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Login</button>
    </form>
    <div class="login-demo">
      <div class="demo-title">Akun demo</div>
      <div class="demo-grid">
        <div><b>Admin:</b> admin / password</div>
        <div><b>Guru:</b> guru1 / password</div>
        <div><b>Kepsek:</b> kepsek / password</div>
      </div>
    </div>
  </div>
  <div class="login-side">
    <div class="side-badge"><i class="fa-solid fa-shield-halved"></i> Validasi Lokasi Backend</div>
    <h2>Absensi hadir lebih terpercaya</h2>
    <p>GPS dan geofencing memastikan guru melakukan absensi hanya di dalam radius sekolah yang ditentukan.</p>
    <div class="side-stats">
      <div class="side-stat"><i class="fa-solid fa-satellite-dish"></i><span>Deteksi GPS Real-time</span></div>
      <div class="side-stat"><i class="fa-solid fa-map-location-dot"></i><span>Radius Geofencing</span></div>
      <div class="side-stat"><i class="fa-solid fa-clock"></i><span>Masuk & Pulang</span></div>
    </div>
  </div>
</div>
</body></html>