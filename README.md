# RAMS

Recognition and Achievement Management System untuk pendataan prestasi mahasiswa dan pencatatan publikasi Tim Media. Aplikasi dibuat menggunakan PHP tanpa framework, koneksi `mysqli_connect`, dan prepared statements, mengikuti spesifikasi `RAMS_Final_Project.pdf`. Tata letak memakai komposisi dashboard dari screenshot CampusHub dengan palet kuning keemasan, panel gelap, dan kartu ringkasan.

## Kebutuhan

- PHP 8.0+ dengan ekstensi `mysqli` dan `mbstring`.
- MySQL 8.0+ atau MariaDB 10.5+.
- Browser modern. Google Fonts dipakai sebagai font tambahan; font sistem menjadi fallback.

## Menjalankan aplikasi

1. Buat database dan tabel dengan mengimpor `database/rams.sql`:

   ```sh
   mysql -u root -p < database/rams.sql
   ```

2. Salin `.env.example` menjadi `.env`, lalu isi `DB_PASSWORD`. Host, nama pengguna, dan nama database dapat disesuaikan di `includes/db.php`.
3. Untuk membuat akun Tim Media pertama, gunakan contoh SQL yang dikomentari di bagian akhir `database/rams.sql`. Buat hash kata sandi terlebih dahulu, ganti nilai contoh, lalu jalankan perintah `INSERT` secara manual.

   Pendaftaran melalui halaman web hanya membuat akun mahasiswa.

4. Jalankan server PHP bawaan untuk penggunaan lokal:

   ```sh
   php -S 127.0.0.1:8000
   ```

5. Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Mahasiswa dapat mendaftar melalui halaman Daftar. Tim Media masuk menggunakan akun yang dibuat pada langkah 3.

## Fitur

- Registrasi mahasiswa, masuk/keluar, pengelolaan profil, hash kata sandi, dan pembatasan akses berdasarkan peran.
- Pengajuan akademik/nonakademik dengan subkategori, tingkat kegiatan, bukti URL wajib, daftar pribadi, detail, dan status.
- Perbaikan pengajuan yang ditolak dengan riwayat keputusan yang tetap tersimpan. Pengajuan yang sudah memiliki keputusan tidak dapat diubah atau dihapus oleh mahasiswa.
- Pemeriksaan Tim Media, alasan penolakan wajib, pencatatan satu atau beberapa tautan publikasi, dan riwayat pemeriksaan.
- Dashboard dan rekap dengan filter kategori, tingkat, status, dan rentang tanggal.
- Pembuatan akun Tim Media oleh pengguna Tim Media yang sudah masuk.

Tautan bukti dan publikasi disimpan sebagai URL; aplikasi tidak menerima unggahan berkas, sesuai spesifikasi.
