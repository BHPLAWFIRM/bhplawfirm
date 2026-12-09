# BHP Lawyer Desk

Dashboard administrasi harian Budihardjo Hardisurjo & Partners (prototipe).

- `index.html` — versi siap pasang di hosting (cukup unggah satu file ini).
- `law-firm-dashboard.html` — sumber yang dipublikasikan sebagai artifact claude.ai.

Login demo: `yudha`, `budihardjo`, `tiur`, `syahdhan` (kata sandi `demo123`).

Catatan: ini prototipe. Login masih simulasi dan sebagian besar data tersimpan di browser masing-masing.
Di luar claude.ai, fitur Chat, Proposal, dan riwayat Email berjalan dalam mode lokal.

## Deploy ke Vercel

Situs ini HTML statis, tanpa proses build.

1. Masuk ke https://vercel.com dengan akun GitHub yang punya akses ke `BHPLAWFIRM/bhplawfirm`.
2. **Add New… → Project → Import** repositori `bhplawfirm`.
3. Framework Preset: **Other**. Biarkan Build Command dan Output Directory kosong (sudah diatur di `vercel.json`).
4. Klik **Deploy**. Setiap push ke branch `main` akan otomatis dideploy ulang.
