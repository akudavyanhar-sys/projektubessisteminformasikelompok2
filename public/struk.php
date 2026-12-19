<?php
require_once __DIR__ . '/../config/database.php';
$pdo = Database::connect();
$id = (int)($_GET['id'] ?? 0);

$trx = $pdo->prepare("SELECT t.*, u.nama_lengkap FROM transaksi t JOIN users u ON t.kasir_id = u.id WHERE t.id = ?");
$trx->execute([$id]);
$t = $trx->fetch();
if (!$t) die("Transaksi tidak ditemukan.");

$det = $pdo->prepare("SELECT d.*, m.nama_menu FROM detail_transaksi d JOIN menu m ON d.menu_id = m.id WHERE d.transaksi_id = ?");
$det->execute([$id]);
$items = $det->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Struk <?= $t['kode_transaksi'] ?></title>
    <style>
        body { font-family: monospace; width: 280px; margin: 20px auto; }
        hr { border: 1px dashed #000; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <center>
        <strong>MIE AYAM & BAKSO DPR SEMPURNA</strong><br>
        Jl. Bumi Manti III No. 29A, Kedaton
    </center>
    <hr>
    No: <?= $t['kode_transaksi'] ?><br>
    Tgl: <?= $t['tanggal'] ?><br>
    Layanan: <?= $t['jenis_layanan'] ?> | Bayar: <?= $t['metode_bayar'] ?><br>
    <hr>
    <?php foreach ($items as $i): ?>
        <?= $i['nama_menu'] ?> x<?= $i['jumlah'] ?> = Rp <?= number_format($i['subtotal'], 0, ',', '.') ?><br>
    <?php endforeach; ?>
    <hr>
    <strong>Total: Rp <?= number_format($t['total_belanja'], 0, ',', '.') ?></strong><br>
    Bayar: Rp <?= number_format($t['uang_diterima'], 0, ',', '.') ?><br>
    Kembali: Rp <?= number_format($t['kembalian'], 0, ',', '.') ?><br>
    <hr>
    <center>Terima Kasih Atas Kunjungan Anda!</center>
    <div class="no-print" style="margin-top:15px;">
        <button onclick="window.print()">Cetak Ulang</button>
        <a href="pos.php">Kembali ke Kasir</a>
    </div>
</body>
</html>
