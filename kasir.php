<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_dashboard.php');
    exit;
}

// Handle manual transaction submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_transaction'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $nama_pembeli = filter_var(trim($_POST['nama_pembeli']), FILTER_SANITIZE_STRING);
    $jumlah_items = $_POST['jumlah'] ?? [];

    if (empty($nama_pembeli)) {
        $_SESSION['error_message'] = "Nama pembeli harus diisi!";
        header('Location: kasir.php');
        exit;
    }

    // Check if at least one product is selected
    $hasSelection = false;
    foreach ($jumlah_items as $barang_id => $jumlah) {
        if ($jumlah > 0) {
            $hasSelection = true;
            break;
        }
    }

    if (!$hasSelection) {
        $_SESSION['error_message'] = "Pilih minimal 1 produk!";
        header('Location: kasir.php');
        exit;
    }

    // Process transaction
    $conn->begin_transaction();

    try {
        foreach ($jumlah_items as $barang_id => $jumlah) {
            $barang_id = intval($barang_id);
            $jumlah = intval($jumlah);

            if ($jumlah <= 0) continue;

            // Get product info
            $stmt = $conn->prepare("SELECT harga, stok FROM barang WHERE id = ?");
            $stmt->bind_param("i", $barang_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();

            if (!$product) {
                throw new Exception("Produk tidak ditemukan");
            }

            if ($jumlah > $product['stok']) {
                throw new Exception("Stok tidak mencukupi");
            }

            $total = $product['harga'] * $jumlah;

            // Insert into penjualan
            $stmt = $conn->prepare("INSERT INTO penjualan (nama_pembeli, barang_id, jumlah, total, status, metode_bayar) VALUES (?, ?, ?, ?, 'lunas', 'Kasir Manual')");
            $stmt->bind_param("siii", $nama_pembeli, $barang_id, $jumlah, $total);
            $stmt->execute();

            // Update stock
            $stmt = $conn->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
            $stmt->bind_param("ii", $jumlah, $barang_id);
            $stmt->execute();
        }

        $conn->commit();
        $_SESSION['success_message'] = "Transaksi berhasil dicatat!";
        header('Location: kasir.php');
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "Gagal: " . $e->getMessage();
        header('Location: kasir.php');
        exit;
    }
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
    <title>Kasir Manual - Bazar Kelas</title>
    <link rel="icon" href="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" type="image/png">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container">
        <header class="header">
            <h1>Kasir Manual</h1>
            <p class="tagline">Input penjualan langsung</p>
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

        <div class="form-container">
            <form id="kasirForm" method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                <div class="form-group">
                    <label for="nama_pembeli">Nama Pembeli *</label>
                    <input type="text" id="nama_pembeli" name="nama_pembeli" required placeholder="Masukkan nama pembeli">
                </div>

                <div class="form-group">
                    <label>Pilih Produk *</label>
                    <div id="productSelections">
                        <?php foreach ($products as $product): ?>
                            <div class="product-selection">
                                <div class="product-select-info">
                                    <img src="<?php echo htmlspecialchars($product['gambar']); ?>" alt="<?php echo htmlspecialchars($product['nama']); ?>" class="product-thumb">
                                    <div>
                                        <strong><?php echo htmlspecialchars($product['nama']); ?></strong>
                                        <span class="price-tag">Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?></span>
                                        <span class="stock-info">(Stok: <?php echo $product['stok']; ?>)</span>
                                    </div>
                                </div>
                                <input
                                    type="number"
                                    name="jumlah[<?php echo $product['id']; ?>]"
                                    class="quantity-input"
                                    min="0"
                                    max="<?php echo $product['stok']; ?>"
                                    value="0"
                                    data-price="<?php echo $product['harga']; ?>"
                                    data-stock="<?php echo $product['stok']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['nama']); ?>"
                                    placeholder="0">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="total-section">
                    <h3>Total: <span id="totalPrice">Rp 0</span></h3>
                </div>

                <button type="submit" name="submit_transaction" class="btn btn-submit">Catat Transaksi</button>
            </form>
        </div>
    </div>

    <div id="notification" class="notification"></div>

    <script src="script.js"></script>
    <script>
        // Calculate total price
        function calculateTotal() {
            let total = 0;
            const inputs = document.querySelectorAll('.quantity-input');

            inputs.forEach(input => {
                const quantity = parseInt(input.value) || 0;
                const price = parseInt(input.dataset.price);
                total += quantity * price;
            });

            document.getElementById('totalPrice').textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        // Add event listeners to all quantity inputs
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('input', calculateTotal);
        });

        // Form validation
        document.getElementById('kasirForm').addEventListener('submit', function(e) {
            const nama = document.getElementById('nama_pembeli').value.trim();

            if (!nama) {
                e.preventDefault();
                showNotification('Nama pembeli harus diisi!', 'error');
                return;
            }

            // Check if at least one product is selected
            const inputs = document.querySelectorAll('.quantity-input');
            let hasSelection = false;
            let validStock = true;

            inputs.forEach(input => {
                const quantity = parseInt(input.value) || 0;
                const stock = parseInt(input.dataset.stock);

                if (quantity > 0) {
                    hasSelection = true;
                    if (quantity > stock) {
                        validStock = false;
                        showNotification(`Stok ${input.dataset.name} tidak mencukupi!`, 'error');
                    }
                }
            });

            if (!hasSelection) {
                e.preventDefault();
                showNotification('Pilih minimal 1 produk!', 'error');
                return;
            }

            if (!validStock) {
                e.preventDefault();
                return;
            }
        });
    </script>
</body>

</html>