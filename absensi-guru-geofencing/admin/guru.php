<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pageTitle = 'Kelola Data Guru'; $active = 'guru';
$pdo = db();
$edit = null;
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND role='guru'");
    $stmt->execute([$id]);
    flash('success','Data guru berhasil dihapus.');
    redirect('/admin/guru.php');
}
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT u.*, g.nip, g.mata_pelajaran, g.no_hp, g.alamat FROM users u LEFT JOIN guru g ON g.user_id=u.id WHERE u.id=? AND u.role='guru'");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? ''); $username = trim($_POST['username'] ?? ''); $email = trim($_POST['email'] ?? '');
    $nip = trim($_POST['nip'] ?? ''); $mapel = trim($_POST['mata_pelajaran'] ?? ''); $nohp = trim($_POST['no_hp'] ?? ''); $alamat = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($nama && $username) {
        if ($id) {
            if ($password !== '') {
                $stmt = $pdo->prepare("UPDATE users SET nama=?,username=?,email=?,password=? WHERE id=? AND role='guru'");
                $stmt->execute([$nama,$username,$email,password_hash($password,PASSWORD_DEFAULT),$id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama=?,username=?,email=? WHERE id=? AND role='guru'");
                $stmt->execute([$nama,$username,$email,$id]);
            }
            $pdo->prepare("UPDATE guru SET nip=?,mata_pelajaran=?,no_hp=?,alamat=? WHERE user_id=?")->execute([$nip,$mapel,$nohp,$alamat,$id]);
            flash('success','Data guru berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (nama,username,email,password,role) VALUES (?,?,?,?, 'guru')");
            $stmt->execute([$nama,$username,$email,password_hash($password ?: 'password', PASSWORD_DEFAULT)]);
            $uid = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO guru (user_id,nip,mata_pelajaran,no_hp,alamat) VALUES (?,?,?,?,?)")->execute([$uid,$nip,$mapel,$nohp,$alamat]);
            flash('success','Guru berhasil ditambahkan.');
        }
        redirect('/admin/guru.php');
    } else { flash('error','Nama dan username wajib diisi.'); }
}
$rows = $pdo->query("SELECT u.*, g.nip, g.mata_pelajaran, g.no_hp FROM users u LEFT JOIN guru g ON g.user_id=u.id WHERE u.role='guru' ORDER BY u.id DESC")->fetchAll();
$success = flash('success'); $error = flash('error');
include __DIR__ . '/../includes/header.php';
?>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert danger"><?= e($error) ?></div><?php endif; ?>
<div class="grid grid-2">
  <div class="card card-pad">
    <div class="card-head"><h3><?= $edit ? 'Edit Guru' : 'Tambah Guru' ?></h3><?php if($edit): ?><a href="<?= BASE_URL ?>/admin/guru.php" class="btn ghost btn-sm">Batal</a><?php endif; ?></div>
    <form method="post" class="form-grid">
      <input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
      <label class="field"><span>Nama</span><input name="nama" required value="<?= e($edit['nama'] ?? '') ?>"></label>
      <label class="field"><span>NIP</span><input name="nip" value="<?= e($edit['nip'] ?? '') ?>"></label>
      <label class="field"><span>Username</span><input name="username" required value="<?= e($edit['username'] ?? '') ?>"></label>
      <label class="field"><span>Email</span><input name="email" type="email" value="<?= e($edit['email'] ?? '') ?>"></label>
      <label class="field"><span>Mata Pelajaran</span><input name="mata_pelajaran" value="<?= e($edit['mata_pelajaran'] ?? '') ?>"></label>
      <label class="field"><span>No. HP</span><input name="no_hp" value="<?= e($edit['no_hp'] ?? '') ?>"></label>
      <label class="field full"><span>Alamat</span><input name="alamat" value="<?= e($edit['alamat'] ?? '') ?>"></label>
      <label class="field full"><span>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?></span><input name="password" type="password" <?= $edit?'':'required' ?>></label>
      <div class="full"><button class="btn primary" type="submit"><i class="fa-solid fa-save"></i> Simpan</button></div>
    </form>
  </div>
  <div class="card">
    <div class="card-pad card-head"><h3>Daftar Guru</h3></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Nama</th><th>Username</th><th>Mapel</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r): ?>
        <tr><td><?= e($r['nama']) ?><div class="muted" style="font-size:.78rem"><?= e($r['nip']) ?></div></td><td><?= e($r['username']) ?></td><td><?= e($r['mata_pelajaran']) ?></td>
          <td class="actions">
            <a class="btn ghost btn-sm" href="?edit=<?= $r['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <a class="btn danger btn-sm" data-confirm="Hapus guru ini?" href="?delete=<?= $r['id'] ?>"><i class="fa-solid fa-trash"></i></a>
          </td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>