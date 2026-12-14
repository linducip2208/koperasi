# Demo Database Snapshot

Snapshot data demo untuk instalasi **demo/staging**, bukan untuk produksi berisi data asli.

## Isi

- 5.000 anggota + user demo
- 15.000 rekening simpanan + transaksi
- 8.000 pinjaman + jadwal + pembayaran
- COA, produk simpanan/pinjaman, kas, jurnal
- Toko/POS, unit usaha, SHU, RAT, zakat, investasi terikat
- Role & permission

## Tidak disertakan (sengaja)

- `settings` dan `payment_providers` (bisa berisi API key/secret) — **struktur tabel tetap ada, datanya kosong**
- session, cache, queue/jobs, token akses
- activity log, arsip report, import batch
- file dokumen/akad/media (file fisik tidak ada di git)

## Restore ke database demo

**Jangan import ke database produksi yang sudah berisi data asli.**

```bash
unzip database/demo/koperasi_demo.zip -d /tmp/koperasi-demo

mysql -u root -p -e "DROP DATABASE IF EXISTS koperasi_demo; CREATE DATABASE koperasi_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p koperasi_demo < /tmp/koperasi-demo/koperasi_demo.sql
```

Set `.env`:

```env
DB_DATABASE=koperasi_demo
```

Lalu:

```bash
php artisan optimize:clear
php artisan optimize
```

Akun demo:

```text
admin@koperasi.local / admin123
manager@koperasi.local / admin123
kasir@koperasi.local / admin123
```

Segera ganti password jika lingkungan demo dapat diakses publik.

## Alternatif tanpa import dump

Gunakan seeder yang sudah tersedia:

```bash
php artisan koperasi:seed-100
php artisan koperasi:seed-demo --members=5000 --tx-per-member=10 --loans-ratio=1.6
php artisan db:seed --class=DemoUserSeeder --force
```
