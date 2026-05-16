<?php
require_once 'config.php';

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
    <title>Bazar Kelas - Jajanan Enak!</title>
    <link rel="icon" href="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" type="image/png">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container">
        <!-- Header -->
        <header class="header">
            <div class="logo-section">
                <img src="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" alt="Logo Bazar" class="logo">
                <h1>Bazar Kelas XI PPLG 2</h1>
            </div>
            <p class="tagline">Jajanan Enak, Harga Terjangkau</p>
        </header>

        <!-- Products Grid -->
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($product['gambar']); ?>" alt="<?php echo htmlspecialchars($product['nama']); ?>">
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($product['nama']); ?></h3>
                        <p class="product-price">Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?></p>
                        <div class="product-stock">
                            <?php if ($product['tersedia'] == 1): ?>
                                <span class="stock-badge available">✓ Tersedia</span>
                            <?php else: ?>
                                <span class="stock-badge unavailable">✗ Belum Tersedia</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Single Order Button Below Grid -->
        <div style="text-align: center; margin-top: 32px;">
            <a href="pesan.php" class="btn btn-primary" style="display: inline-block; max-width: 400px; width: 100%;">Pesan Sekarang</a>
        </div>

        <!-- Footer -->
        <footer class="footer">
            <p>&copy; 2026 Bazar Kelas. Dibuat untuk acara sekolah</p>
        </footer>
    </div>
</body>

</html>