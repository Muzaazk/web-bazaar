<?php
require_once 'config.php';

// Fetch all available products
$query = "SELECT * FROM barang WHERE tersedia = 1 ORDER BY id ASC";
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
    <title>Pesan Sekarang - Bazar Kelas</title>
    <link rel="icon" href="https://mgx-backend-cdn.metadl.com/generate/images/883391/2026-01-05/cd30a77b-4aa7-496e-af0c-077a0de15db1.png" type="image/png">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container">
        <header class="header">
            <h1>Pesan Sekarang</h1>
            <p class="tagline">Isi form di bawah untuk memesan</p>
            <a href="index.php" class="back-link">← Kembali ke Beranda</a>
        </header>

        <div class="form-container">
            <form id="pesanForm" method="POST" action="process_pesan.php">
                <div class="form-group">
                    <label for="nama_pembeli">Nama Pembeli *</label>
                    <input type="text" id="nama_pembeli" name="nama_pembeli" required placeholder="Masukkan nama Anda">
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
                                        <span class="stock-info">
                                            <?php if ($product['tersedia'] == 1): ?>
                                                <span class="stock-badge available" style="font-size: 0.7em; padding: 2px 8px;">✓ Tersedia</span>
                                            <?php else: ?>
                                                <span class="stock-badge unavailable" style="font-size: 0.7em; padding: 2px 8px;">✗ Tidak Tersedia</span>
                                            <?php endif; ?>
                                        </span>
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

                <div class="form-group">
                    <label for="metode_bayar">Metode Pengambilan *</label>
                    <select id="metode_bayar" name="metode_bayar" required>
                        <option value="">Pilih metode</option>
                        <option value="Ambil di tempat">Ambil di tempat</option>
                        <option value="Antar">Antar ke lokasi</option>
                    </select>
                </div>

                <div class="form-group" id="lokasiGroup" style="display: none;">
                    <label for="lokasi">Lokasi Pengantaran *</label>
                    <input type="text" id="lokasi" name="lokasi" placeholder="Masukkan alamat lengkap">
                </div>

                <div class="form-group">
                    <label for="pesan">Catatan (Opsional)</label>
                    <textarea id="pesan" name="pesan" rows="3" placeholder="Catatan khusus untuk pesanan Anda"></textarea>
                </div>

                <div class="total-section">
                    <h3>Total: <span id="totalPrice">Rp 0</span></h3>
                </div>

                <button type="submit" class="btn btn-submit">Kirim Pesanan</button>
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

        // Show/hide location field based on payment method
        document.getElementById('metode_bayar').addEventListener('change', function() {
            const lokasiGroup = document.getElementById('lokasiGroup');
            const lokasiInput = document.getElementById('lokasi');

            if (this.value === 'Antar') {
                lokasiGroup.style.display = 'block';
                lokasiInput.required = true;
            } else {
                lokasiGroup.style.display = 'none';
                lokasiInput.required = false;
                lokasiInput.value = '';
            }
        });

        // Form validation
        document.getElementById('pesanForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const nama = document.getElementById('nama_pembeli').value.trim();
            const metode = document.getElementById('metode_bayar').value;

            if (!nama) {
                showNotification('Nama pembeli harus diisi!', 'error');
                return;
            }

            if (!metode) {
                showNotification('Pilih metode pengambilan!', 'error');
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
                showNotification('Pilih minimal 1 produk!', 'error');
                return;
            }

            if (!validStock) {
                return;
            }

            // Submit form
            this.submit();
        });

        // Show notification from URL parameter
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('success') === '1') {
            showNotification('Pesanan berhasil dicatat! Terima kasih', 'success');
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>

</html>