<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';
$pdo = Database::connect();

// Laporan Penjualan Harian
$harian = $pdo->query("
    SELECT DATE(tanggal) AS tgl, COUNT(*) AS jml_trx, SUM(total_belanja) AS omzet
    FROM transaksi GROUP BY DATE(tanggal) ORDER BY tgl DESC
")->fetchAll();

// Laporan Menu Terlaris (Best-Selling Menu)
$terlaris = $pdo->query("
    SELECT m.nama_menu, SUM(d.jumlah) AS terjual, SUM(d.subtotal) AS pendapatan
    FROM detail_transaksi d JOIN menu m ON d.menu_id = m.id
    GROUP BY m.id ORDER BY terjual DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - DPR Sempurna</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    </style>
</head>
<body>
    <h3>Laporan Penjualan Harian</h3>
    <table>
        <tr><th>Tanggal</th><th>Jumlah Transaksi</th><th>Total Pendapatan</th></tr>
        <?php foreach ($harian as $h): ?>
        <tr>
            <td><?= $h['tgl'] ?></td>
            <td><?= $h['jml_trx'] ?></td>
            <td>Rp <?= number_format($h['omzet'], 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3>Laporan Menu Terlaris (Best-Selling Menu)</h3>
    <table>
        <tr><th>Nama Menu</th><th>Porsi Terjual</th><th>Total Pendapatan</th></tr>
        <?php foreach ($terlaris as $l): ?>
        <tr>
            <td><?= htmlspecialchars($l['nama_menu']) ?></td>
            <td><?= $l['terjual'] ?></td>
            <td>Rp <?= number_format($l['pendapatan'], 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <a href="pos.php">← Kembali ke Halaman Kasir</a>
</body>
</html>
