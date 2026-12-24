# MediaGift

Website kado digital berbasis Laravel. Pelanggan memilih template kado seperti di toko online, lalu admin mengelola pesanan dan memverifikasi pembayaran.

## Fitur

**Pelanggan**
- Registrasi dan login
- Melihat detail produk dan menyusun kado dari template
- Checkout dan instruksi pembayaran

**Admin**
- Pesanan dan verifikasi pembayaran
- Daftar kado digital aktif
- Daftar pelanggan
- Master data: template kado, kategori, paket dan harga, metode pembayaran

## Teknologi

- PHP (Laravel)
- JavaScript
- MySQL
- Vite

## Cara Menjalankan

```bash
git clone https://github.com/mediarayen8/mediagift.git
cd mediagift
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database MySQL, lalu di `.env` ubah `DB_CONNECTION=mysql` dan isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, serta `DB_PASSWORD`. Setelah itu:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

## Demo

customer
https://mediagift-demo.lovestoblog.com

admin
https://mediagift-demo.lovestoblog.com/admin/dashboard

## Pengembang

Riyan Media Febriana · [github.com/mediarayen8](https://github.com/mediarayen8)
