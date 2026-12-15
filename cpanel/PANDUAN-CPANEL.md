# BHP Lawyer Desk: instalasi di cPanel

Versi ini menyimpan semua data (klien, perkara, tugas, tagihan, laporan harian, chat, proposal, dan akun pengguna) di **database MySQL** hosting kantor, sehingga data yang diisi satu orang langsung terlihat oleh seluruh tim di perangkat mana pun.

## Kebutuhan hosting
- cPanel dengan **PHP 7.4 atau lebih baru** (disarankan PHP 8.1+) dan ekstensi `pdo_mysql` (bawaan di hampir semua hosting).
- **MySQL 5.7+ atau MariaDB 10.3+**.
- SSL aktif (AutoSSL / Let's Encrypt di cPanel), agar kata sandi terkirim terenkripsi.

## Langkah instalasi
1. **Buat database.** Di cPanel buka **MySQL® Databases**:
   - Create New Database, misalnya `bhpdesk` (nama lengkapnya menjadi `akuncpanel_bhpdesk`).
   - Add New User, misalnya `bhpapp`, dengan kata sandi kuat.
   - Add User To Database: pilih pengguna dan database tadi, centang **ALL PRIVILEGES**.
2. **Unggah file.** Buka **File Manager**, masuk ke `public_html` (atau buat subfolder, misalnya `public_html/desk`), lalu unggah `bhp-lawyer-desk-cpanel.zip` dan pilih **Extract**.
3. **Hubungkan database.** Buka `https://domainanda.com/api/setup.php`, isi nama database, nama pengguna, dan kata sandi database dari langkah 1, lalu klik **Uji koneksi dan simpan**. File `api/config.php` dibuat otomatis setelah koneksi berhasil, dan halaman setup terkunci. Setelah itu hapus `api/setup.php`. (Cara manual: salin `config.sample.php` menjadi `config.php` lalu edit isinya.)
4. **(Opsional) Impor tabel.** Tabel dibuat otomatis saat aplikasi pertama dibuka. Kalau ingin membuatnya manual, buka **phpMyAdmin**, pilih database, tab **Import**, lalu pilih `database.sql`.
5. **Aktifkan HTTPS.** Pastikan SSL aktif, lalu hapus tanda `#` pada tiga baris terakhir `.htaccess` agar semua akses dialihkan ke `https://`.
6. **Buka aplikasi** di alamat situs (misalnya `https://domainanda.com/desk/`). Akun awal sudah tersedia: `yudha`, `budihardjo`, `felicia`, `jessica`, `tiur`, `syahdhan`. Setiap orang membuat kata sandinya sendiri saat masuk pertama kali.

> **Penting:** segera minta setiap anggota tim masuk dan membuat kata sandinya setelah instalasi. Selama sebuah akun belum punya kata sandi, siapa pun yang mengetahui nama penggunanya bisa membuatkan kata sandi untuk akun itu. Akun yang tidak dipakai bisa dinonaktifkan Managing Associate di **Kelola Pengguna**.

## Cara kerja penyimpanan
- Perubahan tersimpan otomatis ke server dalam hitungan detik. Titik di bilah atas menunjukkan statusnya: hijau (tersimpan), oranye (sedang menyimpan), merah (gagal, dicoba ulang otomatis).
- Setiap browser memeriksa perubahan dari rekan tim kira-kira setiap 4 detik, jadi data dan chat dari orang lain muncul tanpa memuat ulang halaman.
- Jika dua orang mengubah data yang **sama persis** pada waktu yang hampir bersamaan, perubahan yang tersimpan terakhir yang berlaku.
- Kata sandi disimpan dengan `password_hash` (bcrypt) di tabel `bhp_passwords`, tidak pernah dikirim ke browser.
- Percobaan masuk yang gagal dibatasi 10 kali per 15 menit per alamat IP.

## Cadangan data
- **phpMyAdmin → pilih database → Export** untuk mengunduh salinan seluruh data (file `.sql`).
- Atau **cPanel → Backup → Download a MySQL Database Backup**.
- Disarankan rutin, misalnya seminggu sekali.

## Struktur file
| File | Fungsi |
|---|---|
| `index.html` | Aplikasi |
| `api/index.php` | API server (login, simpan dan ambil data) |
| `api/setup.php` | Halaman pengaturan database sekali pakai (hapus setelah selesai) |
| `api/config.sample.php` | Contoh konfigurasi database (salin menjadi `config.php`) |
| `database.sql` | Struktur tabel untuk impor manual (opsional) |
| `.htaccess`, `api/.htaccess` | Pengaturan keamanan Apache |

## Batasan yang perlu diketahui
- Server memeriksa login di setiap permintaan dan hanya mengizinkan Managing Associate mengubah akun pengguna. Pembatasan menu per peran lainnya (misalnya Associate hanya melihat perkaranya sendiri) diatur di aplikasi, bukan di server. Untuk data yang sangat rahasia, aturan akses per data sebaiknya ditambahkan di server.
- Integrasi Google Docs/Sheets/Drive tidak tersedia di versi ini (hanya berjalan di claude.ai). Link draft proposal tetap bisa dibuka di Google Docs.
- Fitur unduh PDF dan font memerlukan koneksi internet.
