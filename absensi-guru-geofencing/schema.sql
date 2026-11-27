CREATE DATABASE IF NOT EXISTS absensi_geofencing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE absensi_geofencing;

DROP TABLE IF EXISTS absensi;
DROP TABLE IF EXISTS jadwal;
DROP TABLE IF EXISTS sekolah;
DROP TABLE IF EXISTS guru;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','guru','kepala_sekolah') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE guru (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  nip VARCHAR(30) DEFAULT NULL,
  mata_pelajaran VARCHAR(100) DEFAULT NULL,
  no_hp VARCHAR(20) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  CONSTRAINT fk_guru_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sekolah (
  id INT PRIMARY KEY,
  nama_sekolah VARCHAR(150) NOT NULL,
  alamat_sekolah TEXT DEFAULT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  radius_meter INT NOT NULL DEFAULT 100
) ENGINE=InnoDB;

CREATE TABLE jadwal (
  id INT PRIMARY KEY,
  jam_masuk TIME NOT NULL,
  jam_pulang TIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE absensi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  tanggal DATE NOT NULL,
  jam_masuk TIME DEFAULT NULL,
  jam_pulang TIME DEFAULT NULL,
  lat_masuk DECIMAL(10,7) DEFAULT NULL,
  lng_masuk DECIMAL(10,7) DEFAULT NULL,
  lat_pulang DECIMAL(10,7) DEFAULT NULL,
  lng_pulang DECIMAL(10,7) DEFAULT NULL,
  jarak_masuk DECIMAL(10,2) DEFAULT NULL,
  jarak_pulang DECIMAL(10,2) DEFAULT NULL,
  status_masuk VARCHAR(30) DEFAULT NULL,
  status_pulang VARCHAR(30) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_tanggal (user_id, tanggal),
  CONSTRAINT fk_absensi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO sekolah (id, nama_sekolah, alamat_sekolah, latitude, longitude, radius_meter)
VALUES (1, 'SMK Contoh Nusantara', 'Jl. Pendidikan No. 1', -6.2000000, 106.8166667, 100);
INSERT INTO jadwal (id, jam_masuk, jam_pulang) VALUES (1, '07:00:00', '15:00:00');

INSERT INTO users (nama, username, email, password, role) VALUES
('Administrator', 'admin', 'admin@sekolah.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Kepala Sekolah', 'kepsek', 'kepsek@sekolah.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kepala_sekolah'),
('Budi Santoso', 'guru1', 'budi@sekolah.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru'),
('Siti Aminah', 'guru2', 'siti@sekolah.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru');

INSERT INTO guru (user_id, nip, mata_pelajaran, no_hp, alamat) VALUES
((SELECT id FROM users WHERE username='guru1'), '198001012005011001', 'Matematika', '081234567890', 'Jakarta'),
((SELECT id FROM users WHERE username='guru2'), '198502022010012002', 'Bahasa Indonesia', '081298765432', 'Jakarta');
