
# MBPhone One-Page (PHP)

## Cara Deploy di XAMPP
1. Ekstrak zip ini ke folder: `C:/xampp/htdocs/mbphone` (Windows) atau `/Applications/XAMPP/htdocs/mbphone` (macOS).
2. Jalankan Apache & MySQL dari XAMPP Control Panel.
3. Buat database `mbphone_db` di phpMyAdmin (`http://localhost/phpmyadmin`).
   - Tabel akan otomatis dibuat oleh `index.php`, atau jalankan SQL manual:

```sql
CREATE TABLE IF NOT EXISTS mbphone_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL,
  product VARCHAR(150) NULL,
  message TEXT NOT NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

4. Akses di browser: `http://localhost/mbphone/`.
5. Edit konfigurasi DB di `index.php` bila perlu:

```php
$dbHost = "localhost";
$dbName = "mbphone_db";
$dbUser = "root";
$dbPass = ""; // default XAMPP kosong
```

## Catatan
- Produk dibagi per kategori (Smartphones, Accessories, Services).
- Form Contact menyimpan data ke database dengan PDO + prepared statements.
- Ada CSRF token untuk keamanan dasar.

## Struktur
```
mbphone/
├── index.php
└── README.md
```
"# error" 
