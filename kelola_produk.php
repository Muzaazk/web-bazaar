<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_dashboard.php');
    exit;
}

// Handle update availability
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $product_id = intval($_POST['product_id']);
    $tersedia = intval($_POST['tersedia']);

    $stmt = $conn->prepare("UPDATE barang SET tersedia = ? WHERE id = ?");
    $stmt->bind_param("ii", $tersedia, $product_id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Status ketersediaan berhasil diupdate!";
    } else {
        $_SESSION['error_message'] = "Gagal update status ketersediaan!";
    }

    header('Location: kelola_produk.php');
    exit;
}

// Handle update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $product_id = intval($_POST['product_id']);
    $stok = intval($_POST['stok']);

    $stmt = $conn->prepare("UPDATE barang SET stok = ? WHERE id = ?");
    $stmt->bind_param("ii", $stok, $product_id);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Stok berhasil diupdate!";
    } else {
        $_SESSION['error_message'] = "Gagal update stok!";
    }

    header('Location: kelola_produk.php');
    exit;
}

// Fetch all products
$query = "SELECT * FROM barang ORDER BY id ASC";
$result = $conn->query($query);
$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Bazar Kelas</title>
    <link rel="icon" href="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" type="image/png">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container">
        <header class="header">
            <h1>Kelola Produk</h1>
            <p class="tagline">Atur ketersediaan dan stok produk</p>
            <a href="admin_dashboard.php" class="back-link">← Kembali ke Dashboard</a>
        </header>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php
                echo htmlspecialchars($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php
                echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="section">
            <h2>Daftar Produk</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Gambar</th>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?php echo $product['id']; ?></td>
                                <td>
                                    <img src="<?php echo htmlspecialchars($product['gambar']); ?>"
                                        alt="<?php echo htmlspecialchars($product['nama']); ?>"
                                        style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                </td>
                                <td><strong><?php echo htmlspecialchars($product['nama']); ?></strong></td>
                                <td>Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline-flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="number" name="stok" value="<?php echo $product['stok']; ?>"
                                            min="0" style="width: 80px; padding: 6px; border: 1px solid var(--border); border-radius: 6px;">
                                        <button type="submit" name="update_stock" class="btn-small btn-primary" style="background: var(--primary);">Update</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if ($product['tersedia'] == 1): ?>
                                        <span class="badge badge-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Tidak Tersedia</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="hidden" name="tersedia" value="<?php echo $product['tersedia'] == 1 ? 0 : 1; ?>">
                                        <button type="submit" name="update_availability"
                                            class="btn-small <?php echo $product['tersedia'] == 1 ? 'btn-danger' : 'btn-success'; ?>">
                                            <?php echo $product['tersedia'] == 1 ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="notification" class="notification"></div>

    <script src="script.js"></script>
</body>

</html>