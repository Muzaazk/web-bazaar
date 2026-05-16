<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Show login form
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $username = filter_var($_POST['username'], FILTER_SANITIZE_STRING);
        $password = $_POST['password'];

        if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: admin_dashboard.php');
            exit;
        } else {
            $login_error = "Username atau password salah!";
        }
    }
?>
    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Bazar Kelas</title>
        <link rel="icon" href="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" type="image/png">
        <link rel="stylesheet" href="style.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    </head>

    <body>
        <div class="container">
            <div class="login-container">
                <h1>Admin Login</h1>
                <?php if (isset($login_error)): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($login_error); ?></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-submit">Login</button>
                </form>
                <a href="index.php" class="back-link">← Kembali ke Beranda</a>
            </div>
        </div>
    </body>

    </html>
<?php
    exit;
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get filter date
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';

// Fetch statistics
if ($filter_date) {
    $total_sales_query = "SELECT SUM(total) as total_sales, COUNT(*) as total_transactions FROM penjualan WHERE status = 'lunas' AND DATE(tanggal) = ?";
    $stmt = $conn->prepare($total_sales_query);
    $stmt->bind_param("s", $filter_date);
    $stmt->execute();
    $stats_result = $stmt->get_result();

    $total_items_query = "SELECT SUM(jumlah) as total_items FROM penjualan WHERE status = 'lunas' AND DATE(tanggal) = ?";
    $stmt = $conn->prepare($total_items_query);
    $stmt->bind_param("s", $filter_date);
    $stmt->execute();
    $items_result = $stmt->get_result();
} else {
    $total_sales_query = "SELECT SUM(total) as total_sales, COUNT(*) as total_transactions FROM penjualan WHERE status = 'lunas'";
    $stats_result = $conn->query($total_sales_query);

    $total_items_query = "SELECT SUM(jumlah) as total_items FROM penjualan WHERE status = 'lunas'";
    $items_result = $conn->query($total_items_query);
}

$stats = $stats_result->fetch_assoc();
$items_stats = $items_result->fetch_assoc();

// Fetch recent transactions with date filter
if ($filter_date) {
    $recent_query = "SELECT p.*, b.nama as nama_barang 
                     FROM penjualan p 
                     JOIN barang b ON p.barang_id = b.id 
                     WHERE DATE(p.tanggal) = ?
                     ORDER BY p.tanggal DESC";
    $stmt = $conn->prepare($recent_query);
    $stmt->bind_param("s", $filter_date);
    $stmt->execute();
    $recent_result = $stmt->get_result();
} else {
    $recent_query = "SELECT p.*, b.nama as nama_barang 
                     FROM penjualan p 
                     JOIN barang b ON p.barang_id = b.id 
                     ORDER BY p.tanggal DESC 
                     LIMIT 50";
    $recent_result = $conn->query($recent_query);
}

// Function to format date in Indonesian
function formatTanggalIndonesia($tanggal)
{
    $hari = array(
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    );

    $bulan = array(
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    );

    $timestamp = strtotime($tanggal);
    $hari_nama = $hari[date('l', $timestamp)];
    $tanggal_angka = date('j', $timestamp);
    $bulan_nama = $bulan[date('n', $timestamp)];
    $tahun = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);

    return "$hari_nama, $tanggal_angka $bulan_nama $tahun $jam";
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bazar Kelas</title>
    <link rel="icon" href="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" type="image/png">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container">
        <header class="header">
            <h1>Admin Dashboard</h1>
            <div class="admin-nav">
                <a href="index.php" class="nav-link">Beranda</a>
                <a href="kelola_produk.php" class="nav-link">Kelola Produk</a>
                <a href="kasir.php" class="nav-link">Kasir Manual</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </header>

        <!-- Filter Section -->
        <div class="section">
            <h2>Filter Laporan</h2>
            <form method="GET" action="" class="filter-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="filter_date">Pilih Tanggal</label>
                        <input type="date" id="filter_date" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>" class="form-control">
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Tampilkan</button>
                        <?php if ($filter_date): ?>
                            <a href="admin_dashboard.php" class="btn btn-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Penjualan</h3>
                <p class="stat-value">Rp <?php echo number_format($stats['total_sales'] ?? 0, 0, ',', '.'); ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Transaksi</h3>
                <p class="stat-value"><?php echo $stats['total_transactions'] ?? 0; ?></p>
            </div>
            <div class="stat-card">
                <h3>Barang Terjual</h3>
                <p class="stat-value"><?php echo $items_stats['total_items'] ?? 0; ?> item</p>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="section">
            <h2>Transaksi <?php echo $filter_date ? 'Tanggal ' . date('d/m/Y', strtotime($filter_date)) : 'Terbaru'; ?></h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>Nama Pembeli</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                            <th>Metode</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_result->num_rows > 0): ?>
                            <?php while ($trans = $recent_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $trans['id']; ?></td>
                                    <td><?php echo formatTanggalIndonesia($trans['tanggal']); ?></td>
                                    <td><?php echo htmlspecialchars($trans['nama_pembeli']); ?></td>
                                    <td><?php echo htmlspecialchars($trans['nama_barang']); ?></td>
                                    <td><?php echo $trans['jumlah']; ?></td>
                                    <td>Rp <?php echo number_format($trans['total'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($trans['metode_bayar'] ?: '-'); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $trans['status'] === 'lunas' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($trans['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 24px; color: var(--text-secondary);">Tidak ada transaksi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="notification" class="notification"></div>

    <script src="script.js"></script>
</body>

</html>