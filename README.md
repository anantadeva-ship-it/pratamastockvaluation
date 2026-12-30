# PRATAMA Stock Valuation — paket self-hosting

Website responsif berbasis HTML/CSS/JavaScript + endpoint PHP opsional.

## Instalasi tercepat (hosting PHP / cPanel)

1. Ekstrak ZIP. Unggah **isi folder** `pratama-stock-valuation` ke `public_html/` menggunakan File Manager cPanel atau FTP. Pastikan `index.html`, `style.css`, `app.js`, dan folder `api/` berada pada tingkat yang benar.
2. Buka domain Anda. Kalkulator dan input manual bekerja tanpa konfigurasi tambahan.
3. Untuk memperbarui harga AS, daftar Finnhub, salin `api/config.example.php` menjadi `api/config.php`, lalu isi `FINNHUB_API_KEY` pada server. Jangan bagikan kunci dan jangan commit `config.php` ke GitHub.
4. Pastikan server memiliki PHP 8+ dan ekstensi cURL. Uji `https://domain-anda/api/quotes.php?market=US` — akan menghasilkan JSON.
5. Tekan tombol **Perbarui harga** di website. Server membatasi cache minimal 5 menit; default 15 menit. Kuota dan lisensi bergantung penyedia.

## GitHub Pages / Netlify / hosting HTML statis

Unggah `index.html`, `style.css`, `app.js` dan folder `api/` jika diinginkan (PHP **tidak akan berjalan** di GitHub Pages). Kalkulator, filter, tambah/edit emiten, ekspor CSV, tema dan watchlist tetap bekerja. Pembaruan otomatis membutuhkan server terpisah dan perubahan endpoint di `app.js` atau hosting PHP.

## Status data & batasan

- Daftar awal terdiri dari 24 saham Indonesia dan 24 saham AS. **Bukan seluruh emiten kedua bursa.**
- Lima baris emiten Indonesia berisi *contoh historis* dari percakapan tanggal 17 Desember 2026, **belum diverifikasi**. Lainnya kosong sampai ada input atau feed.
- API Finnhub pada paket ini mengembalikan **harga saham AS**, bukan EPS TTM. Masukkan EPS sendiri dan cantumkan tanggal serta sumber laporan; jangan menafsirkan harga tanpa EPS sebagai nilai wajar.
- Pasar Indonesia saat ini menggunakan input manual/snapshot historis: API IDX real-time memerlukan penyedia dan izin/lisensi data yang sesuai.
- API Finnhub Free dapat memiliki pembatasan lisensi untuk penggunaan pribadi; cek ketentuan sebelum website dipublikasikan secara komersial.
- Pengaturan dan watchlist disimpan di localStorage browser, bukan akun lintas perangkat.
- Angka `g` dan `Y` adalah asumsi dapat diubah, **bukan** feed yield AAA yang tersinkron otomatis.
- Data tidak valid, EPS ≤ 0 atau harga kosong: `Belum dinilai`.
- Tidak ada login/admin dashboard. Jika berencana menjual situs, tambahkan otentikasi, storage terpusat, rate-limit, dan feed berlisensi.

## Rumus

`Nilai wajar = EPS × (8.5 + 2 × g) × 4.4 / Y`, dengan `g` dan `Y` dalam angka persentase (misalnya 10, bukan 0.10).

`Potensi kenaikan = (Nilai wajar / Harga pasar − 1) × 100%`

`Margin of safety = (1 − Harga pasar / Nilai wajar) × 100%`

`Harga pada MOS target = Nilai wajar × (1 − MOS target/100)`

Model Graham ini hanya ilustrasi valuasi; tidak cocok untuk semua sektor/siklus laba. Tidak ada jaminan kinerja atau keuntungan.

## Keamanan

- File `api/.htaccess` berusaha melindungi config pada Apache. Pada Nginx, atur blokir akses file config secara terpisah. Yang terbaik: letakkan kunci pada environment server (`FINNHUB_API_KEY`).
- Jangan gunakan API key pada JavaScript di browser.
- Backup manual data Anda melalui Ekspor CSV, karena localStorage bisa terhapus.
