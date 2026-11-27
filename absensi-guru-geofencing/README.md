# Sistem Informasi Absensi Guru Berbasis Geofencing

Aplikasi web PHP + MySQL untuk absensi guru dengan validasi lokasi GPS/geofencing.

## Stack
- PHP 8 (XAMPP)
- MySQL/MariaDB
- HTML/CSS/JS, Leaflet + OpenStreetMap

## Setup (XAMPP)
1. Pastikan folder proyek ada di `C:\xampp\htdocs\absensi-guru-geofencing` (atau sesuaikan `BASE_URL` di `config/config.php`).
2. Jalankan Apache dan MySQL di XAMPP.
3. Import database: buka phpMyAdmin atau jalankan `mysql -u root < schema.sql`.
4. Akses: `http://localhost/absensi-guru-geofencing/login.php`

## Akun Demo
- Admin: `admin` / `password`
- Guru: `guru1` / `password`
- Kepala Sekolah: `kepsek` / `password`

## Fitur
- **Admin**: dashboard, CRUD guru, pengaturan sekolah/radius geofencing via peta, jam kerja, data absensi, laporan cetak.
- **Guru**: dashboard, deteksi GPS real-time, peta sekolah+radius, jarak, absensi masuk/pulang, riwayat.
- **Kepala Sekolah**: dashboard ringkasan, daftar hadir/belum, data absensi, laporan.

## Mekanisme Geofencing
- Browser meminta izin lokasi GPS.
- Frontend menampilkan jarak dan status radius.
- Saat absen, koordinat dikirim ke `api/attendance.php`.
- **Backend memvalidasi ulang** jarak Haversine terhadap koordinat/radius sekolah di database; jika di luar radius, absensi ditolak.
- Satu guru hanya bisa 1x masuk dan 1x pulang per hari kerja.

## Catatan
- Gunakan HTTPS/localhost untuk izin geolocation browser yang konsisten.
- Zona waktu: `Asia/Jakarta`.