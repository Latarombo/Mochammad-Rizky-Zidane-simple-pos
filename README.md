# Simple POS

## Persiapan

- Laragon (MySQL 8, PHP 8).
- Clone : `https://gitlab.com/glplusspluss/nama-simple-pos.git`
- Folder: `laragon\www\simple-pos`
- Impor database: `mysql -u root < database/simple_pos.sql`
- Buka `http://localhost/simple-pos/`
- Login: `kasir1` / `kasir123`

## Masalah

1. **Input Transaksi** — klik Simpan dua kali, transaksi tersimpan dobel.
2. **Laporan Harian** — tanggal 15-11-2026 tertulis Rp 19.100.500, tetapi uang di kasir Rp 18.476.500.
3. **Daftar Transaksi** — bulan November 2026 page program lemot.
4. **Laporan Stok** — error saat dibuka.

## Ketentuan
- Buat git masing" dengan format [nama]-simple-pos.
- Invite @pradipta.iko ke project git masing"
- Kerjakan Persatu masalah = satu commit ke git masing".
- Buat file `JAWABAN.md`: penyebab + perbaikan tiap masalah. 