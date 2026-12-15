# BHP Lawyer Desk

Dashboard administrasi harian Budihardjo Hardisurjo & Partners.

| File | Isi |
| --- | --- |
| `index.html` | **Versi bersih** untuk dipakai: tanpa data contoh, hanya berisi akun tim BHP. Inilah yang dideploy ke Vercel. |
| `demo.html` | Versi demo dengan data contoh fiktif (kata sandi demo `demo123`). Tidak ikut dideploy. |
| `law-firm-dashboard.html` | Sumber versi demo yang dipublikasikan sebagai artifact claude.ai. Tidak ikut dideploy. |

## Login pertama (versi bersih)

Akun yang tersedia: `budihardjo`, `felicia`, `jessica` (Managing Partner), `yudha` (Managing Associate), `tiur`, `syahdhan` (Associate).

1. Ketik nama pengguna dan kata sandi baru (minimal 8 karakter), lalu klik **Masuk**.
2. Ketik ulang kata sandi di kolom konfirmasi, lalu klik **Masuk** lagi.
3. Kata sandi bisa diganti lewat tombol **Ganti sandi** di bawah menu. Managing Associate dapat mengatur ulang kata sandi anggota di **Kelola Pengguna**.

## Keterbatasan yang perlu diketahui

- Data (perkara, klien, tugas, tagihan, kata sandi) tersimpan di **browser masing-masing pengguna**, belum di server bersama. Data yang diisi satu orang tidak terlihat oleh rekan lain dan hilang bila data browser dihapus.
- Login berjalan di browser, bukan sistem keamanan server. Jangan simpan data klien yang sangat rahasia sebelum ada backend.
- Di luar claude.ai, Chat, Proposal, dan riwayat Email berjalan dalam mode lokal (per browser).

## Google Drive, Docs, dan Spreadsheet

Menu **Google Workspace** (ketik langsung di Google Docs dan Spreadsheet, jelajah folder Google Drive) memakai connector Google Drive, Google Docs, dan Google Sheets dari akun claude.ai masing-masing pengguna, sehingga hanya berfungsi saat dashboard dibuka sebagai artifact di claude.ai. Di versi Vercel menu ini menampilkan petunjuk tersebut. Agar berfungsi di luar claude.ai diperlukan OAuth Client ID Google Cloud milik firma.

## Deploy ke Vercel

Situs ini HTML statis, tanpa proses build.

1. Masuk ke https://vercel.com dengan akun GitHub yang punya akses ke `BHPLAWFIRM/bhplawfirm`.
2. **Add New… → Project → Import** repositori `bhplawfirm`.
3. Framework Preset: **Other**. Biarkan Build Command dan Output Directory kosong (sudah diatur di `vercel.json`).
4. Klik **Deploy**. Setiap push ke branch `main` akan otomatis dideploy ulang.


## Versi situs mandiri (HTML to Site / hosting statis)

File `site/index.html` adalah versi bersih yang siap diunggah ke layanan hosting satu file HTML (misalnya HTML to Site, Netlify Drop, Firebase Hosting).
Isinya sama dengan `index.html`, tanpa menu Google Workspace (hanya berfungsi di claude.ai), dengan judul, deskripsi, dan ikon tab sendiri.
Tombol "Edit di aplikasi" pada draft proposal membuka Google Docs di tab baru.

## Versi cPanel (PHP + MySQL)

Folder `cpanel/` berisi versi dengan database bersama untuk hosting cPanel: `index.html` (aplikasi), `api/index.php` (API PHP), `api/config.sample.php` (contoh konfigurasi), dan `database.sql`. Panduan lengkap ada di `cpanel/PANDUAN-CPANEL.md`. File `api/config.php` berisi kata sandi database dan tidak disimpan di repositori.
