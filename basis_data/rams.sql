-- Membuat database dan tabel utama untuk aplikasi RAMS.
CREATE DATABASE IF NOT EXISTS rams CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rams;

CREATE TABLE IF NOT EXISTS pengguna (
  id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(150) NOT NULL,
  nomor_identitas VARCHAR(30) NULL UNIQUE,
  surel VARCHAR(150) NOT NULL UNIQUE,
  kata_sandi VARCHAR(255) NOT NULL,
  peran ENUM('mahasiswa','media') NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengajuan (
  id_pengajuan INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  kategori ENUM('akademik','nonakademik') NOT NULL,
  subkategori VARCHAR(100) NOT NULL,
  judul VARCHAR(255) NOT NULL,
  nama_kegiatan VARCHAR(255) NOT NULL,
  penyelenggara VARCHAR(150) NOT NULL,
  tanggal_kegiatan DATE NOT NULL,
  lokasi VARCHAR(150) NULL,
  tingkat_kegiatan ENUM('institusi','kabupaten_kota','provinsi','nasional','internasional') NOT NULL,
  capaian VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  tautan_bukti VARCHAR(500) NULL,
  status ENUM('terkirim','tolak','terbit') NOT NULL DEFAULT 'terkirim',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pengajuan_pengguna (id_pengguna),
  INDEX idx_pengajuan_status (status),
  INDEX idx_pengajuan_tanggal (tanggal_kegiatan),
  CONSTRAINT fk_pengajuan_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS riwayat_verifikasi (
  id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengajuan INT NOT NULL,
  id_pemeriksa INT NOT NULL,
  keputusan ENUM('tolak','terbit') NOT NULL,
  catatan TEXT NULL,
  diperiksa_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_riwayat_pengajuan (id_pengajuan),
  CONSTRAINT fk_riwayat_pengajuan FOREIGN KEY (id_pengajuan) REFERENCES pengajuan(id_pengajuan) ON DELETE RESTRICT,
  CONSTRAINT fk_riwayat_pemeriksa FOREIGN KEY (id_pemeriksa) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publikasi (
  id_publikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengajuan INT NOT NULL,
  id_penerbit INT NOT NULL,
  media_publikasi ENUM('instagram','situs_web','facebook','lainnya') NOT NULL,
  tautan_publikasi VARCHAR(500) NOT NULL,
  diterbitkan_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_publikasi_pengajuan (id_pengajuan),
  CONSTRAINT fk_publikasi_pengajuan FOREIGN KEY (id_pengajuan) REFERENCES pengajuan(id_pengajuan) ON DELETE RESTRICT,
  CONSTRAINT fk_publikasi_penerbit FOREIGN KEY (id_penerbit) REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contoh akun Tim Media pertama. Jalankan manual setelah membuat hash kata sandi:
-- php -r "echo password_hash('kata-sandi', PASSWORD_DEFAULT), PHP_EOL;"
-- Ganti <hash-kata-sandi> dengan hasil perintah di atas, lalu jalankan INSERT ini:
-- INSERT INTO pengguna (nama_lengkap, surel, kata_sandi, peran)
-- VALUES ('Nama Petugas', 'media@kampus.ac.id', '<hash-kata-sandi>', 'media');
