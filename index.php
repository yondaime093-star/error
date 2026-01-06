<?php
// ===============================
// MBPhone - One Page Company Profile (Dark)
// Tech: PHP + HTML + CSS (single file), PDO (MySQL), CSRF
// ===============================
session_start();

// ---------- CONFIG ----------
$siteName    = "MBPhone";
$tagline     = "Smartphone solutions for modern life.";
$companyDesc = "MBPhone adalah perusahaan ritel dan layanan smartphone yang berfokus pada kualitas, transparansi, dan pengalaman pelanggan. Kami menyediakan perangkat terbaru, aksesoris, serta layanan perbaikan yang cepat dan terpercaya.";

// DB Config (ubah sesuai servermu)
$dbHost = "localhost";
$dbName = "mbphone_db";
$dbUser = "root";
$dbPass = ""; // contoh XAMPP default kosong, ganti di server produksi

// ---------- PDO CONNECT ----------
$pdo = null;
$dbError = null;
try {
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Buat tabel jika belum ada (opsional, boleh dihapus jika sudah buat manual)
    $pdo->exec("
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
    ");
} catch (Throwable $e) {
    $dbError = "DB error: " . $e->getMessage();
}

// ---------- CSRF ----------
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ---------- DATA PRODUK ----------
$smartphones = [
    ['title' => 'MBPhone X1',        'price' => 3499000, 'img' => 'https://picsum.photos/seed/mbx1/600'],
    ['title' => 'MBPhone X1 Pro',    'price' => 4899000, 'img' => 'https://picsum.photos/seed/mbx1pro/600'],
    ['title' => 'MBPhone Lite',      'price' => 2299000, 'img' => 'https://picsum.photos/seed/mblite/600'],
    ['title' => 'MBPhone Max',       'price' => 5699000, 'img' => 'https://picsum.photos/seed/mbmax/600'],
];
$accessories = [
    ['title' => 'MB Buds Pro',       'price' => 799000,  'img' => 'https://picsum.photos/seed/mbbuds/600'],
    ['title' => 'MB Shield Case',    'price' => 149000,  'img' => 'https://picsum.photos/seed/mbcase/600'],
    ['title' => 'MB Fast Charger',   'price' => 249000,  'img' => 'https://picsum.photos/seed/mbcharger/600'],
    ['title' => 'MB PowerBank 20K',  'price' => 399000,  'img' => 'https://picsum.photos/seed/mbpb/600'],
];
$services = [
    ['title' => 'Screen Repair',      'price' => 350000,  'img' => 'https://picsum.photos/seed/screenfix/600'],
    ['title' => 'Battery Replacement','price' => 300000,  'img' => 'https://picsum.photos/seed/battery/600'],
    ['title' => 'Software Tune-up',   'price' => 150000,  'img' => 'https://picsum.photos/seed/tuneup/600'],
    ['title' => 'Cleaning Service',   'price' => 80000,   'img' => 'https://picsum.photos/seed/clean/600'],
];

// ---------- GET SELECTED PRODUCT ----------
$selectedProduct = trim($_GET['product'] ?? '');

// ---------- HANDLE CONTACT FORM ----------
$formStatus = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {

    // CSRF check
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $formStatus = ['type' => 'error', 'text' => 'Sesi kadaluarsa atau token tidak valid. Muat ulang halaman.'];
    } elseif (!$pdo) {
        $formStatus = ['type' => 'error', 'text' => 'Tidak dapat terhubung ke database.'];
    } else {
        // Ambil & validasi input
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $product = trim($_POST['product'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || $email === '' || $message === '') {
            $formStatus = ['type' => 'error', 'text' => 'Mohon lengkapi semua kolom wajib.'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $formStatus = ['type' => 'error', 'text' => 'Format email tidak valid.'];
        } else {
            // Batasan panjang ringan
            $name    = mb_substr($name, 0, 100);
            $email   = mb_substr($email, 0, 120);
            $product = mb_substr($product, 0, 150);

            // Simpan ke DB
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO mbphone_messages (name, email, product, message, ip, user_agent)
                    VALUES (:name, :email, :product, :message, :ip, :ua)
                ");
                $stmt->execute([
                    ':name'    => $name,
                    ':email'   => $email,
                    ':product' => ($product !== '' ? $product : null),
                    ':message' => $message,
                    ':ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
                    ':ua'      => $_SERVER['HTTP_USER_AGENT'] ?? null,
                ]);

                $formStatus = ['type' => 'success', 'text' => 'Terima kasih! Pesan Anda telah tersimpan. Kami akan menghubungi Anda.'];
                // Reset selected product setelah berhasil
                $selectedProduct = '';
            } catch (Throwable $e) {
                $formStatus = ['type' => 'error', 'text' => 'Maaf, gagal menyimpan pesan: ' . htmlspecialchars($e->getMessage())];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= htmlspecialchars($siteName) ?> - Company Profile</title>
    <meta name="description" content="Company profile MBPhone: smartphone, aksesoris, dan layanan perbaikan." />
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📱</text></svg>">

    <style>
        /* ==== RESET & BASE ==== */
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; scroll-behavior: smooth; }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Segoe UI Emoji", "Segoe UI Symbol", sans-serif;
            background: #0a0a0a;
            color: #f2f2f2;
            line-height: 1.6;
        }
        a { color: #ffffff; text-decoration: none; }
        img { max-width: 100%; display: block; }
        h2 { margin-top: 0; }

        /* ==== NAVBAR ==== */
        .navbar {
            position: sticky; top: 0;
            background: #000000; border-bottom: 1px solid #222;
            z-index: 1000;
        }
        .nav-container {
            max-width: 1100px; margin: 0 auto;
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 16px;
        }
        .brand { font-weight: 700; letter-spacing: 0.5px; }
        .menu { display: flex; gap: 18px; }
        .menu a { padding: 8px 10px; border-radius: 6px; }
        .menu a:hover, .menu a:focus { background: #1a1a1a; }

        /* ==== SECTION ==== */
        section { padding: 64px 16px; border-bottom: 1px solid #111; }
        .container { max-width: 1100px; margin: 0 auto; }

        /* ==== HERO ==== */
        .hero {
            min-height: 68vh; display: grid; place-items: center; text-align: center;
            background: radial-gradient(1200px 400px at 50% -20%, #111 30%, #000 70%);
        }
        .hero h1 { font-size: clamp(28px, 6vw, 48px); margin: 0 0 12px; }
        .hero .muted { color: #cfcfcf; margin-bottom: 22px; }
        .cta { display: inline-block; padding: 12px 18px; background: #ffffff; color: #000; border-radius: 8px; font-weight: 600; }

        /* ==== GRID ==== */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .card { background: #0f0f0f; border: 1px solid #191919; border-radius: 12px; padding: 20px; }
        .muted { color: #c9c9c9; }

        /* ==== SHOP ==== */
        .shop-subnav { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .pill { border: 1px solid #1a1a1a; border-radius: 999px; padding: 8px 12px; background: #0f0f0f; }
        .shop-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
        .product { border: 1px solid #1a1a1a; background: #0f0f0f; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; }
        .product img { aspect-ratio: 1/1; object-fit: cover; background: #111; }
        .product .info { padding: 14px; }
        .product .title { font-weight: 600; }
        .product .price { color: #cfcfcf; margin-top: 6px; }
        .product .btn { margin: 14px; margin-top: auto; background: #ffffff; color: #000; text-align: center; padding: 10px 12px; border-radius: 8px; font-weight: 600; }

        /* ==== CONTACT ==== */
        .form { display: grid; gap: 12px; grid-template-columns: 1fr 1fr; }
        .form .full { grid-column: 1 / -1; }
        .input, textarea {
            width: 100%; background: #0f0f0f; border: 1px solid #1a1a1a; border-radius: 8px; padding: 12px; color: #fff;
        }
        textarea { min-height: 140px; resize: vertical; }
        .btn-primary { background: #ffffff; color: #000; padding: 12px 16px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; }
        .alert { padding: 12px 14px; border-radius: 8px; margin-bottom: 12px; }
        .alert.success { background: #0f1a0f; border: 1px solid #1f3d1f; color: #b6f0b6; }
        .alert.error   { background: #1a0f0f; border: 1px solid #3d1f1f; color: #f0b6b6; }

        /* ==== FOOTER ==== */
        footer { padding: 22px 16px; text-align: center; color: #aaaaaa; }

        /* ==== RESPONSIVE ==== */
        @media (max-width: 900px) {
            .grid-2 { grid-template-columns: 1fr; }
            .shop-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 560px) {
            .menu { gap: 10px; }
            .shop-grid { grid-template-columns: 1fr; }
            .form { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- NAV -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="brand"><?= htmlspecialchars($siteName) ?></div>
            <div class="menu" role="navigation" aria-label="Navigasi">
                <a href="#home">Home</a>
                <a href="#about">About Us</a>
                <a href="#shop">Shop</a>
                <a href="#contact">Contact</a>
            </div>
        </div>
    </nav>

    <!-- HOME -->
    <section id="home" class="hero">
        <div class="container">
            <h1><?= htmlspecialchars($siteName) ?></h1>
            <p class="muted"><?= htmlspecialchars($tagline) ?></p>
            <a class="cta" href="#shop">Lihat Produk</a>
        </div>
    </section>

    <!-- ABOUT -->
    <section id="about">
        <div class="container">
            <h2>About Us</h2>
            <div class="grid-2">
                <div class="card">
                    <p class="muted"><?= nl2br(htmlspecialchars($companyDesc)) ?></p>
                </div>
                <div class="card">
                    <h3 style="margin-top:0">Nilai & Fokus</h3>
                    <ul>
                        <li>Kualitas perangkat & layanan yang terukur.</li>
                        <li>Garansi dan layanan purna jual yang jelas.</li>
                        <li>Transparansi harga dan ketersediaan stok.</li>
                        <li>Respons cepat untuk kebutuhan pelanggan.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- SHOP -->
    <section id="shop">
        <div class="container">
            <h2>Shop</h2>
            <p class="muted">Telusuri produk per kategori berikut.</p>

            <div class="shop-subnav">
                <a class="pill" href="#smartphones">Smartphones</a>
                <a class="pill" href="#accessories">Accessories</a>
                <a class="pill" href="#services">Services</a>
            </div>

            <!-- Smartphones -->
            <section id="smartphones" style="padding-top:24px;">
                <h3>Smartphones</h3>
                <div class="shop-grid">
                    <?php foreach ($smartphones as $p): ?>
                        <div class="product">
                            <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                            <div class="info">
                                <div class="title"><?= htmlspecialchars($p['title']) ?></div>
                                <div class="price">Rp <?= number_format($p['price'], 0, ',', '.') ?></div>
                            </div>
                            <a class="btn" href="?product=<?= urlencode($p['title']) ?>#contact">Tanyakan / Order</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Accessories -->
            <section id="accessories" style="padding-top:24px;">
                <h3>Accessories</h3>
                <div class="shop-grid">
                    <?php foreach ($accessories as $p): ?>
                        <div class="product">
                            <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                            <div class="info">
                                <div class="title"><?= htmlspecialchars($p['title']) ?></div>
                                <div class="price">Rp <?= number_format($p['price'], 0, ',', '.') ?></div>
                            </div>
                            <a class="btn" href="?product=<?= urlencode($p['title']) ?>#contact">Tanyakan / Order</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Services -->
            <section id="services" style="padding-top:24px;">
                <h3>Services</h3>
                <div class="shop-grid">
                    <?php foreach ($services as $p): ?>
                        <div class="product">
                            <img src="<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                            <div class="info">
                                <div class="title"><?= htmlspecialchars($p['title']) ?></div>
                                <div class="price">Mulai Rp <?= number_format($p['price'], 0, ',', '.') ?></div>
                            </div>
                            <a class="btn" href="?product=<?= urlencode($p['title']) ?>#contact">Tanyakan / Order</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </section>

    <!-- CONTACT -->
    <section id="contact">
        <div class="container">
            <h2>Contact</h2>
            <p class="muted">Hubungi kami untuk pertanyaan, ketersediaan stok, atau melakukan order.</p>

            <?php if ($dbError): ?>
                <div class="alert error"><?= htmlspecialchars($dbError) ?></div>
            <?php endif; ?>

            <?php if ($formStatus): ?>
                <div class="alert <?= $formStatus['type'] ?>">
                    <?= htmlspecialchars($formStatus['text']) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="form" novalidate>
                <input type="hidden" name="contact_submit" value="1" />
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>" />
                <div>
                    <label for="name">Nama</label>
                    <input class="input" type="text" id="name" name="name" placeholder="Nama Anda" required />
                </div>
                <div>
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" placeholder="nama@domain.com" required />
                </div>

                <?php if ($selectedProduct !== ''): ?>
                    <div class="full">
                        <label for="product">Produk</label>
                        <input class="input" type="text" id="product" name="product"
                               value="<?= htmlspecialchars($selectedProduct) ?>" readonly />
                    </div>
                <?php else: ?>
                    <div class="full">
                        <label for="product">Produk (opsional)</label>
                        <input class="input" type="text" id="product" name="product" placeholder="Tulis nama produk jika ada" />
                    </div>
                <?php endif; ?>

                <div class="full">
                    <label for="message">Pesan</label>
                    <textarea id="message" name="message" placeholder="Tulis pesan Anda..." required></textarea>
                </div>
                <div class="full">
                    <button class="btn-primary" type="submit">Kirim</button>
                </div>
            </form>

            <div class="card" style="margin-top:16px">
                <h3 style="margin-top:0">Informasi Perusahaan</h3>
                <p class="muted">
                    Alamat: JL. Contoh No. 123, Kota<br/>
                    Email: support@mbphone.id<br/>
                    Telepon/WhatsApp: 08xx-xxxx-xxxx
                </p>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        &copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. All rights reserved.
    </footer>
</body>
</html>
