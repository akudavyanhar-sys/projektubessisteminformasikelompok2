<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';

$pdo = Database::connect();
$menus =$pdo->query("SELECT * FROM menu ORDER BY kategori, nama_menu")->fetchAll();
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $jenis_layanan =$_POST['jenis_layanan'] ?? 'Dine-in';
        $metode_bayar  =$_POST['metode_bayar'] ?? 'Tunai';
        $uang_diterima = filter_var($_POST['uang_diterima'], FILTER_VALIDATE_FLOAT);
        $items         =$_POST['qty'] ?? [];

        if ($metode_bayar === 'Tunai' && ($uang_diterima === false \vert{}\vert{}$uang_diterima < 0)) {
            throw new Exception("Nominal uang yang dimasukkan tidak valid.");
        }

        $pdo->beginTransaction();$total = 0;
        $detail_list = [];

        foreach ($items as $menu_id =>$qty) {
            $qty = (int)$qty;
            if ($qty <= 0) continue;

            $stmt =$pdo->prepare("SELECT * FROM menu WHERE id = ? FOR UPDATE");
            $stmt->execute([$menu_id]);
            $m =$stmt->fetch();

            if (!$m || $m['stok'] <$qty) {
                throw new Exception("Stok tidak mencukupi untuk menu: " . ($m['nama_menu'] ?? 'Unknown'));
            }

            $subtotal = $m['harga'] *$qty;
            $total +=$subtotal;
            $detail_list[] = ['menu_id' =>$menu_id, 'qty' => $qty, 'subtotal' =>$subtotal];
        }

        if (empty($detail_list)) {
            throw new Exception("Pilih minimal 1 menu pesanan.");
        }

        if ($metode_bayar === 'QRIS') {
            $uang_diterima =$total;
        }

        if ($uang_diterima <$total) {
            throw new Exception("Uang tunai kurang! Total belanja: Rp " . number_format($total, 0, ',', '.'));
        }

        $kembalian = $uang_diterima -$total;
        $kode = 'TRX-' . date('YmdHis');

        $stmt =$pdo->prepare("INSERT INTO transaksi (kode_transaksi, jenis_layanan, metode_bayar, total_belanja, uang_diterima, kembalian, kasir_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kode, $jenis_layanan,$metode_bayar, $total,$uang_diterima, $kembalian,$_SESSION['user']['id']]);
        $trx_id =$pdo->lastInsertId();

        foreach ($detail_list as $d) {$pdo->prepare("INSERT INTO detail_transaksi (transaksi_id, menu_id, jumlah, subtotal) VALUES (?, ?, ?, ?)")
                ->execute([$trx_id, $d['menu_id'],$d['qty'], $d['subtotal']]);$pdo->prepare("UPDATE menu SET stok = stok - ? WHERE id = ?")
                ->execute([$d['qty'],$d['menu_id']]);
        }

        $pdo->commit();
        header("Location: struk.php?id=$trx_id");
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction())$pdo->rollBack();
        $pesan =$e->getMessage();
    }
}

$icons = ['Mie Ayam' => '🍜', 'Bakso' => '🍲', 'Minuman' => '🥤', 'Topping' => '🥟'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir POS - DPR Sempurna</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 min-h-screen text-stone-800">
    <!-- Navbar -->
    <header class="bg-white border-b border-stone-200 sticky top-0 z-10 shadow-sm">
