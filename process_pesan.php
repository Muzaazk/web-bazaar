<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $nama_pembeli = filter_var(trim($_POST['nama_pembeli']), FILTER_SANITIZE_STRING);
    $metode_bayar = filter_var(trim($_POST['metode_bayar']), FILTER_SANITIZE_STRING);
    $lokasi = filter_var(trim($_POST['lokasi'] ?? ''), FILTER_SANITIZE_STRING);
    $pesan = filter_var(trim($_POST['pesan'] ?? ''), FILTER_SANITIZE_STRING);
    $jumlah_items = $_POST['jumlah'] ?? [];

    // Validate input
    if (empty($nama_pembeli) || empty($metode_bayar)) {
        header('Location: pesan.php?error=required_fields');
        exit;
    }

    if ($metode_bayar === 'Antar' && empty($lokasi)) {
        header('Location: pesan.php?error=lokasi_required');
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
        header('Location: pesan.php?error=no_product');
        exit;
    }

    // Process each selected product
    $conn->begin_transaction();

    try {
        foreach ($jumlah_items as $barang_id => $jumlah) {
            $barang_id = intval($barang_id);
            $jumlah = intval($jumlah);

            if ($jumlah <= 0) continue;

            // Get product info with prepared statement
            $stmt = $conn->prepare("SELECT harga, stok, tersedia FROM barang WHERE id = ?");
            $stmt->bind_param("i", $barang_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();

            if (!$product) {
                throw new Exception("Produk tidak ditemukan");
            }

            if ($product['tersedia'] != 1) {
                throw new Exception("Produk tidak tersedia");
            }

            if ($jumlah > $product['stok']) {
                throw new Exception("Stok tidak mencukupi");
            }

            $total = $product['harga'] * $jumlah;

            // Insert into penjualan with prepared statement
            $stmt = $conn->prepare("INSERT INTO penjualan (nama_pembeli, barang_id, jumlah, total, status, pesan, metode_bayar, lokasi) VALUES (?, ?, ?, ?, 'lunas', ?, ?, ?)");
            $stmt->bind_param("siiisss", $nama_pembeli, $barang_id, $jumlah, $total, $pesan, $metode_bayar, $lokasi);
            $stmt->execute();

            // Update stock with prepared statement
            $stmt = $conn->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
            $stmt->bind_param("ii", $jumlah, $barang_id);
            $stmt->execute();
        }

        $conn->commit();
        header('Location: pesan.php?success=1');
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        header('Location: pesan.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: pesan.php');
    exit;
}
