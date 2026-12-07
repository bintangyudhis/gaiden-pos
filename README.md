# Gaiden POS

Aplikasi kasir (Point of Sale) untuk toko dan UMKM. Master yang dijual sebagai
jasa ke mitra: satu kode sumber, diubah sedikit per mitra (nama toko, logo,
paket harga). Dibangun dari nol mengikuti referensi
[Dikasir](https://github.com/aryadwiputra/point-of-sales) (Laravel 13 +
Inertia 3 + React 19), bukan fork dan bukan salinan kode.

> Catatan lisensi: referensi Dikasir berlisensi AGPL-3.0. Bila Gaiden POS
> di-hosting per mitra dan dipakai lewat jaringan, kode hasil ubahannya wajib
> ditawarkan sumbernya ke pemakai. Lisensi repo ini diputuskan Yudhis di akhir
> proyek.

## Apa itu Gaiden POS

Kasir untuk toko fisik: kasir memasukkan barang yang dibeli pelanggan,
aplikasi menghitung total (termasuk diskon dan PPN 11%), menerima pembayaran
(tunai atau transfer), mencetak struk, dan stok barang berkurang otomatis.
Pemilik melihat laporan penjualan dan laba, mengelola produk, pelanggan,
pemasok, outlet, dan gudang dari satu dasbor.

## Cara kerja bisnisnya

1. Pemilik mendaftarkan produk (nama, SKU, barcode, harga beli, harga jual,
   stok minimum) beserta kategori dan satuannya.
2. Kasir membuka shift, melayani pelanggan di layar kasir: cari produk atau
   pindai barcode, masukkan ke keranjang, terapkan diskon atau poin member,
   lalu bayar.
3. Setiap transaksi selesai mengurangi stok, mencatat laba, dan bisa dicetak
   struknya (80mm).
4. Pemilik memesan barang ke pemasok lewat pembelian; barang masuk menambah
   stok dan mencatat hutang bila belum lunas.
5. Stok dipindah antar gudang, dihitung lewat stock opname, dan diperingatkan
   bila menipis.
6. Laporan penjualan, laba, dan produk terlaris bisa diekspor ke Excel.

## Cara kerja websitenya

- Satu aplikasi Laravel: halaman web (Inertia + React) untuk kasir dan admin,
  API JSON (Sanctum) untuk integrasi.
- Peran dan izin (spatie/laravel-permission): `owner` (semua akses), `admin`
  (kelola data dan laporan, tanpa kelola pengguna), `kasir` (kasir dan
  pelanggan saja). Pendaftaran akun publik dimatikan; akun dibuat pemilik.
- Multi-outlet dan multi-gudang: stok dicatat per gudang (`product_warehouse`),
  outlet punya gudang masing-masing.
- Harga dan PPN dihitung di server, bukan di browser, supaya tidak bisa diubah
  dari sisi klien.

## Instalasi

Syarat: PHP 8.3+, Composer, Node.js 20+, SQLite (bawaan) atau MySQL.

```bash
git clone https://github.com/bintangyudhis/gaiden-pos.git
cd gaiden-pos
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Seeder membuat 3 akun demo (kata sandi semua: `password`):

| Peran  | Email                  |
| ------ | ---------------------- |
| owner  | owner@gaidenpos.test   |
| admin  | admin@gaidenpos.test   |
| kasir  | kasir@gaidenpos.test   |

Ganti kata sandi demo sebelum dipakai di luar latihan. Untuk
pengembangan lokal, ubah `APP_DEBUG=true` di `.env` (`.env.example`
sengaja `false` supaya instalasi produksi tidak menampilkan jejak
galat); di server produksi biarkan `false` dan matikan `expose_php`
di php.ini supaya header `X-Powered-By` tidak bocor.

## Cara menjalankan

```bash
# mode pengembangan (dua terminal)
php artisan serve
npm run dev

# build aset produksi
npm run build

# tes
php artisan test
```

Buka http://127.0.0.1:8000 lalu masuk dengan salah satu akun demo.

## Menghubungkan ke website lain (API v1)

Semua endpoint memakai token Sanctum (`Authorization: Bearer <token>`) dan
dibatasi 60 request/menit. Token dibuat di halaman Profil > Token API
(nama + masa berlaku 7/30/90/365 hari atau tanpa batas; token mentah hanya
tampil sekali), atau lewat endpoint `POST /api/v1/tokens` dengan token lain
yang sudah ada. Token yang kedaluwarsa atau dicabut menjawab 401.

Format respons konsisten: daftar memakai paginasi Laravel (`data`,
`current_page`, `per_page`, `total`); satu objek memakai JSON objek
langsung; galat memakai `message` dan `errors` (validasi = 422).
Kasir dengan outlet asal hanya melihat dan bertransaksi di outlet itu
(daftar dan detail penjualan di luar outletnya menjawab 404); pemilik
dan admin bebas semua outlet. Checkout API tetap wajib shift terbuka
(kecuali pemilik), sama seperti kasir web.

| Endpoint               | Keterangan                              |
| ---------------------- | --------------------------------------- |
| `GET /api/v1/me` | Profil pemilik token (nama, email, peran, outlet asal) |
| `GET /api/v1/outlets` | Outlet yang boleh dipakai token ini |
| `GET /api/v1/tokens` | Daftar token sendiri (tanpa token mentah) |
| `POST /api/v1/tokens` | Buat token (`name`, `expires_in_days` 1-365) |
| `DELETE /api/v1/tokens/{id}` | Cabut token sendiri |
| `GET /api/v1/products` | Daftar produk aktif, `search`, `category_id`, `per_page` (maks 100) |
| `GET /api/v1/products/{id}` | Satu produk beserta kategori dan satuan |
| `GET /api/v1/categories` | Daftar kategori aktif beserta jumlah produk |
| `GET /api/v1/sales` | Daftar penjualan, filter `outlet_id`, `status`, `search`, `per_page` (maks 100). Untuk laporan: `status=completed` + rentang tanggal diolah di sisi pemanggil |
| `GET /api/v1/sales/{id}` | Satu penjualan beserta barang dan pembayaran |
| `POST /api/v1/sales` | Buat transaksi kasir (keranjang + pembayaran), harga dihitung server. Terima juga `promo_code` dan `points_redeemed` (member); respons memuat `promo_code`, `promo_discount`, `points_redeemed`, `points_earned`. Dukung header `Idempotency-Key` (lihat Mode offline) |
| `POST /api/v1/sales/{id}/void` | Batalkan transaksi selesai (`void_reason` wajib, butuh izin penjualan-batalkan). Stok dikembalikan, poin dan pemakaian promo dibalikkan |
| `GET /api/v1/purchases` | Daftar pembelian (PO) |
| `GET /api/v1/purchases/{id}` | Satu pembelian beserta barangnya |
| `POST /api/v1/purchases` | Buat PO draf |

Contoh:

```bash
# 1. Ambil token (simpan token mentahnya, hanya tampil sekali)
curl -s -X POST http://127.0.0.1:8000/api/v1/tokens \
  -H "Authorization: Bearer <token-lama>" \
  -H "Content-Type: application/json" \
  -d '{"name": "integrasi-toko", "expires_in_days": 90}'

# 2. Cek siapa pemilik token dan stok produk
curl -H "Authorization: Bearer <token>" \
  http://127.0.0.1:8000/api/v1/me
curl -H "Authorization: Bearer <token>" \
  "http://127.0.0.1:8000/api/v1/products?search=kopi"

# 3. Buat penjualan (PPN 11% dihitung server; kirim ulang dengan
#    Idempotency-Key yang sama mengembalikan transaksi yang sama)
curl -s -X POST http://127.0.0.1:8000/api/v1/sales \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: order-toko-2026-12-07-001" \
  -d '{"outlet_id": 1, "items": [{"product_id": 3, "qty": 2}],
       "payments": [{"method": "tunai", "amount": 10000}]}'

# 4. Ambil data laporan (transaksi selesai di satu outlet)
curl -H "Authorization: Bearer <token>" \
  "http://127.0.0.1:8000/api/v1/sales?outlet_id=1&status=completed&per_page=100"
```

Rencana integrasi berikutnya: webhook pembayaran Midtrans/Xendit dan
WhatsApp gateway untuk kirim struk.

## Mode offline

Kasir tetap bisa mencatat transaksi saat koneksi putus. Layar kasir
menampilkan penanda "Anda sedang offline" dan jumlah transaksi yang
menunggu. Checkout yang ditekan saat offline disimpan di antrean
(localStorage browser) beserta kunci idempotency-nya; begitu online,
antrean diputar otomatis ke server (atau lewat tombol "Sinkronkan
sekarang"). Server menolak duplikat: kirim ulang kunci yang sama
mengembalikan transaksi pertama, jadi sinkronisasi yang terputus lalu
diulang tidak membuat dua transaksi. Header `Idempotency-Key` (1-100
karakter, unik per pengguna) juga bisa dipakai langsung di
`POST /api/v1/sales`; kirim ulang kunci yang sama menjawab 201 dengan
transaksi yang sama, kunci yang dipakai transaksi gagal (mis. stok
kurang) boleh dipakai lagi. Batasan: hanya checkout baru yang
diantrekan; menyelesaikan transaksi ditahan tetap butuh koneksi, dan
stok yang tampil saat offline adalah stok terakhir sebelum putus.

## Modul (rencana 2 minggu, 30 Nov - 13 Des 2026)

1. Scaffold + autentikasi + dasbor (Hari 1, selesai)
2. Master data produk/kategori/satuan, pelanggan, pemasok
3. Kasir: keranjang, tahan/lanjutkan, pembayaran, struk (Hari 2, selesai)
4. Stok multi-gudang, transfer, opname (Hari 3, selesai)
5. Pembelian, penerimaan barang, hutang pemasok (Hari 4, selesai)
6. Promo, diskon, PPN 11%, loyalty member (Hari 5, selesai)
7. Laporan penjualan dan laba + ekspor Excel (Hari 6, selesai)
8. Multi-outlet, shift kasir, peran dan log aktivitas (Hari 7, selesai)
9. API Sanctum, integrasi, mode offline (Hari 8, selesai)
10. Audit menyeluruh + README final (Hari 8, selesai)

Daftar issue rencana fitur ada di tab Issues repo ini (#1-#10, semua
tertutup).

## Batasan yang diketahui

- Transfer stok selalu diterima penuh, belum ada terima sebagian
  (Hari 3); terima barang selalu ke gudang yang tertulis di PO,
  belum bisa ubah gudang saat terima; retur ke pemasok belum ada
  (Hari 4).
- Promo dan tukar poin hanya berlaku di checkout langsung, belum bisa
  dipakai pada transaksi ditahan; tidak ada tier member, hanya member
  atau bukan (Hari 5).
- Ekspor XLSX detail penjualan dibatasi 5.000 baris barang (pakai CSV
  atau persempit tanggal untuk rentang lebih besar); laporan hanya
  menghitung transaksi selesai, transaksi ditahan dan batal tidak
  masuk (Hari 6).
- Shift dihitung per kasir, bukan per perangkat kasir, jadi dua kasir
  tidak bisa berbagi satu laci yang sama; log aktivitas belum punya
  ekspor (Hari 7).
- Mode offline hanya mengantrekan checkout baru; menyelesaikan
  transaksi ditahan tetap butuh koneksi; stok yang tampil saat offline
  adalah stok terakhir sebelum putus (Hari 8).
- Kunci idempotency disimpan tanpa masa kedaluwarsa otomatis; baris
  lama perlu dibersihkan manual dari basis data bila menumpuk
  (Hari 8).
- Belum ada webhook pembayaran dan WhatsApp gateway; belum ada
  pengujian di MySQL/PostgreSQL produksi (pengembangan dan tes memakai
  SQLite); belum ada uji browser sungguhan untuk antrean offline
  (baru diuji lewat tes HTTP sinkronisasi dan build Vite).

## Dependensi + versi

- PHP 8.3, Laravel 13.44
- Inertia Laravel 3 + @inertiajs/react 3, React 19, Vite 8, Tailwind CSS 3
- laravel/sanctum 4.5 (token API), spatie/laravel-permission 8.5 (peran dan izin)
- laravel/breeze 2.4 (autentikasi), PHPUnit 12 (tes)
- Database: SQLite untuk pengembangan, MySQL/PostgreSQL untuk produksi

## Status

Hari 1 (30 Nov 2026): scaffold, autentikasi + peran, master data (kategori,
satuan, produk, pelanggan, pemasok, outlet, gudang), API v1 baca, 43 tes.
Kasir dan modul transaksi belum ada.

Hari 2 (1 Des 2026): modul kasir selesai (issue #4). Layar kasir (cari produk
dan scan barcode, keranjang multi-item, diskon per barang dan diskon global,
PPN 11% exclusive/inclusive, pembayaran tunai/transfer/QRIS/debit/kartu
termasuk split payment dan kembalian), tahan dan lanjutkan transaksi, struk
80mm siap cetak, riwayat penjualan beserta filter dan ringkasan omzet,
batalkan transaksi mengembalikan stok. Stok berkurang dalam satu transaksi
database dengan kunci baris supaya tidak terjual melebihi stok. API v1
penjualan (lihat, buat) ditambah. Total 63 tes, 199 assertions, semua lolos.

Hari 3 (2 Des 2026): modul stok multi-gudang selesai (issue #5). Stok dicatat
per gudang (tabel pivot `product_warehouse`) dan setiap perubahan tercatat di
`stock_movements` beserta stok sebelum dan sesudahnya. Transfer stok antar
gudang: buat draf, kirim (stok keluar dari gudang asal), terima (stok masuk
gudang tujuan), atau batalkan (stok kembali bila sudah dikirim). Opname: buat
per gudang dengan stok tercatat disalin otomatis, isi hasil hitung fisik,
lalu selesaikan untuk menyesuaikan stok ke hasil hitung dan mencatat
selisihnya. Penjualan dan pembatalan penjualan ikut tercatat di riwayat
mutasi. Perbaikan ikutannya: `GREATEST` MySQL di SaleService diganti hitung
PHP supaya jalan di SQLite (basis data pengembangan dan tes memakai SQLite).
Batasan yang diketahui: transfer selalu diterima penuh, belum ada terima
sebagian. Total 87 tes, 290 assertions, semua lolos.

Hari 4 (3 Des 2026): modul pembelian selesai (issue #6). PO pembelian: buat
draf (pemasok, gudang tujuan, tanggal PO, jatuh tempo bayar, diskon global,
pajak 0% atau PPN 11%), pesan ke pemasok, atau batalkan (PO yang sudah
menerima barang tidak bisa dibatalkan). Penerimaan barang: tiap baris PO bisa
diterima sebagian dan berulang sampai terpenuhi; barang yang diterima
langsung masuk stok gudang PO dan tercatat sebagai mutasi pembelian beserta
dokumen penerimaannya (nomor TRM). Hutang pemasok: tiap PO mencatat total
hutang sebesar total PO; pembayaran dicatat per cicilan (tunai, transfer,
QRIS, debit, kartu) dan tidak boleh melebihi sisa hutang; halaman Hutang
menampilkan total hutang, jumlah PO belum lunas, dan nilai yang sudah jatuh
tempo. API v1 pembelian (lihat, buat PO draf) ditambah. Izin baru:
pembelian-lihat, pembelian-kelola, hutang-kelola (kasir tidak punya akses).
Perbaikan ikutannya: route binding pembelian sempat memakai nama variabel
yang tidak cocok dengan nama parameter route (`$purchase` vs `{pembelian}`)
sehingga aksi pesan/terima/bayar tidak berjalan; diperbaiki dengan memakai
`$pembelian` di controller. Batasan yang diketahui: terima barang selalu ke
gudang yang tertulis di PO, belum bisa ubah gudang saat terima; retur ke
pemasok belum ada. Total 114 tes, 380 assertions, semua lolos.

Hari 5 (4 Des 2026): modul promo + loyalty member selesai (issue #7).
Promo: kode unik (persen atau nominal, batas maks diskon untuk persen,
min belanja, masa berlaku, kuota pakai, khusus member atau bukan) dengan
halaman kelola sendiri dan izin baru promo-lihat/promo-kelola (kasir tidak
punya akses). Loyalty: member dapat 1 poin per Rp10.000 grand total, tukar
1 poin = Rp100 maksimal sebesar belanja setelah promo dan tidak melebihi
saldo poin; riwayat poin tampil di halaman pelanggan. Kasir: cek kode promo
terhadap subtotal, tampilkan poin pelanggan terpilih, kolom kode promo dan
tukar poin; diskon promo dan tukar poin masuk ke discount_total dan
dipotong sebelum PPN 11%. Batalkan transaksi membalikkan poin (perolehan
dihapus, tukaran dikembalikan) dan mengembalikan satu pemakaian promo.
Seeder membawa 3 promo contoh: HEMAT10 (10% maks Rp50.000, min Rp100.000),
GAIDEN5K (Rp5.000, min Rp50.000), MEMBER15 (15% maks Rp100.000, khusus
member, kuota 100). Batasan yang diketahui: promo dan tukar poin hanya
berlaku di checkout langsung, belum bisa dipakai pada transaksi ditahan;
tidak ada tier member, hanya member atau bukan. Total 168 tes, 552
assertions, semua lolos.

Hari 6 (5 Des 2026): modul laporan penjualan dan laba selesai (issue #8).
Halaman Laporan (izin laporan-lihat, owner dan admin; kasir ditolak):
filter tanggal, outlet, dan kasir; kartu ringkasan omzet, laba kotor,
margin, transaksi, rata-rata per transaksi, pendapatan bersih, HPP,
diskon, dan PPN. Tabel per hari, produk terlaris, per kategori, per
kasir, per metode bayar, per outlet, plus daftar transaksi. Rumus:
pendapatan bersih = subtotal dikurangi diskon (sebelum PPN); HPP =
jumlah harga beli x qty; laba kotor = pendapatan bersih dikurangi HPP.
Harga beli dicatat per barang saat transaksi (kolom baru
sale_items.cost, diisi SaleService di checkout langsung dan transaksi
ditahan) supaya laba tetap benar walau harga beli produk berubah
kemudian. Ekspor CSV (streaming) dan XLSX asli (penulis minimal tanpa
dependensi baru) untuk jenis penjualan, produk, dan harian. Batasan
yang diketahui: ekspor XLSX detail penjualan dibatasi 5.000 baris
barang (pakai CSV atau persempit tanggal untuk rentang lebih besar);
laporan hanya menghitung transaksi selesai, transaksi ditahan dan batal
tidak masuk. Total 183 tes, 622 assertions, semua lolos. Halaman
laporan dan kedua ekspor sudah dicoba lewat server lokal.

Hari 7 (6 Des 2026): multi-outlet, shift kasir, peran dan log aktivitas
selesai (issue #9). Shift kasir (izin shift-akses, owner, admin, kasir):
kasir wajib membuka shift dengan modal awal sebelum bisa bertransaksi,
checkout, tahan, dan selesaikan transaksi ditahan ditolak bila tidak ada
shift terbuka di outlet itu, aturan dijaga di SaleService supaya berlaku
untuk web dan API; tutup shift menghitung kas yang seharusnya ada (modal
awal + pembayaran tunai selama shift) dan selisihnya, pembayaran non-tunai
dan transaksi batal tidak masuk hitungan; pemilik dikecualikan dari
wajib shift supaya bisa koreksi; dasbor menampilkan shift yang sedang
berjalan dan kas yang seharusnya ada saat itu. Peran dan pengguna (izin
pengguna-kelola, hanya pemilik): halaman Pengguna untuk menambah pengguna,
mengubah peran (owner, admin, kasir) dan outlet asal, serta menghapus
pengguna; peran akun sendiri tidak bisa diubah dan akun sendiri tidak bisa
dihapus. Multi-outlet: pengguna bisa dipasangi outlet asal (kolom baru
users.outlet_id); kasir dengan outlet asal hanya melihat outlet itu di
kasir dan ditolak checkout di outlet lain, pemilik dan admin bebas semua
outlet; akun kasir contoh di seeder dipasangi Outlet Pusat. Log aktivitas:
semua kejadian penting tercatat (login, transaksi dibuat, transaksi
dibatalkan, shift dibuka, shift ditutup, pengguna dibuat/diubah/dihapus)
dengan pelaku, outlet, keterangan, dan alamat IP; halaman Log Aktivitas
(izin log-lihat, owner dan admin; kasir ditolak) dengan filter pengguna,
aksi, dan tanggal; log tidak bisa dihapus dari aplikasi. Menu samping
hanya menampilkan Shift, Log Aktivitas, dan Pengguna bila pengguna punya
izinnya. Total 216 tes, 712 assertions, semua lolos. Batasan yang
diketahui: shift dihitung per kasir, bukan per perangkat kasir, jadi dua
kasir tidak bisa berbagi satu laci yang sama; log aktivitas belum punya
ekspor.

Hari 8 (7 Des 2026): API Sanctum, integrasi, mode offline, audit, dan
README final selesai (issue #10, proyek Gaiden POS selesai). Token API:
endpoint buat/lihat/cabut token (masa berlaku 1-365 hari), token
kedaluwarsa menjawab 401, token mentah hanya tampil sekali; halaman
Profil > Token API untuk kelola token dari web. Endpoint baru
`/api/v1/me` dan `/api/v1/outlets`; void penjualan lewat API
(`/api/v1/sales/{id}/void`, butuh izin penjualan-batalkan, stok
dikembalikan, poin dan pemakaian promo dibalikkan). Penegakan outlet di
API: kasir dengan outlet asal ditolak checkout di outlet lain dan hanya
melihat penjualan outletnya (daftar dan detail di luar outletnya
menjawab 404); checkout API tetap wajib shift terbuka. Mode offline:
kunci idempotency (`Idempotency-Key`) di API dan kasir web, kirim ulang
kunci yang sama mengembalikan transaksi pertama; layar kasir menampilkan
penanda offline, antrean transaksi di localStorage, sinkronisasi
otomatis saat online dan tombol sinkron manual, respons JSON
sinkronisasi. Audit: sapuan secret di riwayat git bersih (hanya nilai
demo/tes), `composer audit` tanpa advisori, login dibatasi 5 percobaan
oleh Breeze, API dibatasi 60/menit, header keamanan ditambahkan
(nosniff, SAMEORIGIN, referrer, permissions) beserta tesnya, dan
`.env.example` diubah ke APP_DEBUG=false. Uji server lokal: halaman
login 200, API tanpa token 401, `/me`, produk, dan outlet menjawab data
asli, dua POST penjualan dengan kunci sama mengembalikan transaksi yang
sama lalu void lewat API mengembalikannya ke voided. Batasan yang
diketahui: antrean offline belum diuji di browser sungguhan (baru tes
HTTP dan build Vite); kunci idempotency tanpa kedaluwarsa otomatis;
`npm audit` tidak bisa jalan karena kebijakan proxy jaringan VM;
X-Powered-By masih tampil di server bawaan PHP (matikan expose_php di
php.ini produksi). Total 249 tes, 830 assertions, semua lolos; build
Vite lolos.
