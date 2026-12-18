# Jawaban Analisis & Perbaikan Simple POS

## 1. Input Transaksi saat klik Simpan dua kali, transaksi tersimpan dobel

### Penyebab
Pada `assets/sales-form.js`, event listener `submit` pada `#sale-form` tidak menonaktifkan tombol **Simpan** (`#save-sale`) selama proses `fetch()` berlangsung maupun setelah transaksi berhasil disimpan. Jika tombol **Simpan** diklik dua kali dengan cepat (atau diklik lagi setelah tersimpan), request `POST` ke `sales/store.php` terkirim lebih dari sekali sehingga transaksi tersimpan dobel.

### Perbaikan
Di `assets/sales-form.js`:
- Mengambil referensi elemen tombol `#save-sale` (`saveSaleButton`).
- Pada handler `submit`, mengecek jika `saveSaleButton.disabled` sudah `true` maka langsung `return`, lalu mengeset `saveSaleButton.disabled = true` sebelum memanggil `fetch()`.
- Jika response gagal (`!response.ok`) atau masuk ke blok `catch`, mengembalikan `saveSaleButton.disabled = false` agar kasir dapat mencoba menyimpan ulang.
- Jika transaksi berhasil disimpan, membiarkan `saveSaleButton.disabled = true` dan mengaktifkannya kembali (`saveSaleButton.disabled = false`) saat tombol **Transaksi Baru** (`#new-sale`) diklik.

---

## 2. Laporan Harian pada tanggal 15-11-2026 tertulis Rp 19.100.500, tetapi uang di kasir Rp 18.476.500

### Penyebab
Pada `reports/daily.php`, kedua query laporan (query ringkasan total penjualan dan query ringkasan per kasir) hanya memfilter `sale_date = ?` tanpa memfilter `status = 'completed'`. Akibatnya, transaksi yang sudah dibatalkan (`status = 'cancelled'`) pada tanggal `2026-11-15` (total Rp 624.000) ikut dijumlahkan ke dalam total penjualan.

### Perbaikan
Di `reports/daily.php`:
- Menambahkan kondisi `AND status = 'completed'` pada query ringkasan total (`WHERE sale_date = ? AND status = 'completed'`).
- Menambahkan kondisi `AND s.status = 'completed'` pada query ringkasan per kasir (`WHERE s.sale_date = ? AND s.status = 'completed'`).

---

## 3. Daftar Transaksi di bulan November 2026 page program lemot

### Penyebab
1. **N+1 Query** pada `sales/index.php`: setelah mengambil daftar transaksi dalam satu bulan (6.000 transaksi pada November 2026), kode menjalankan `foreach` yang mengeksekusi query `SELECT name FROM customers WHERE customer_code = ?` berulang kali untuk setiap baris transaksi.
2. **Tidak ada index pada `customers.customer_code`** di `database/simple_pos.sql`: setiap pencarian berdasarkan `customer_code` melakukan *full table scan* pada tabel `customers`.

### Perbaikan
1. Di `sales/index.php`, menggabungkan pengambilan nama pelanggan langsung ke query utama menggunakan `LEFT JOIN customers c ON c.customer_code = s.customer_code` (dengan `COALESCE(c.name, '-') AS customer_name`) dan menghapus loop `foreach` `$customerStatement`.
2. Menambahkan index `idx_customers_customer_code` pada kolom `customers.customer_code` di database lokal (`ALTER TABLE customers ADD INDEX idx_customers_customer_code (customer_code)`) serta di `database/simple_pos.sql` (`KEY idx_customers_customer_code (customer_code)`).

---

## 4. Laporan Stok — error saat dibuka

### Penyebab
Pada `reports/stock.php` baris 12, query `SELECT COUNT(*) AS rows FROM products WHERE name LIKE ? OR sku LIKE ?` menggunakan `rows` sebagai alias kolom tanpa *backtick*. `ROWS` merupakan *reserved keyword*, sehingga menyebabkan SQL syntax error saat halaman dibuka.

### Perbaikan
Di `reports/stock.php`:
- Mengganti alias `AS rows` pada query baris 12 menjadi `AS total_rows`.
- Menyesuaikan pembacaan key array pada baris 15 dari `['rows']` menjadi `['total_rows']`.
