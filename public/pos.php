<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';

$pdo = Database::connect();
$menus = $pdo->query("SELECT * FROM menu ORDER BY kategori, nama_menu")->fetchAll();
$pesan = ''; $tipe = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $jenis_layanan = $_POST['jenis_layanan'] ?? 'Dine-in';
        $metode_bayar  = $_POST['metode_bayar'] ?? 'Tunai';
        $uang_diterima = filter_var($_POST['uang_diterima'], FILTER_VALIDATE_FLOAT);
        $items         = $_POST['qty'] ?? [];

        if ($uang_diterima === false || $uang_diterima < 0) {
            throw new Exception("Nominal uang yang dimasukkan tidak valid.");
        }

        $pdo->beginTransaction();
        $total = 0;
        $detail_list = [];

        foreach ($items as $menu_id => $qty) {
            $qty = (int)$qty;
            if ($qty <= 0) continue;

            $stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ? FOR UPDATE");
            $stmt->execute([$menu_id]);
            $m = $stmt->fetch();

            if (!$m || $m['stok'] < $qty) {
                throw new Exception("Stok tidak mencukupi untuk menu: " . ($m['nama_menu'] ?? 'Unknown'));
            }

            $subtotal = $m['harga'] * $qty;
            $total += $subtotal;
            $detail_list[] = ['menu_id' => $menu_id, 'qty' => $qty, 'subtotal' => $subtotal];
        }

        if (empty($detail_list)) {
            throw new Exception("Pilih minimal 1 menu pesanan.");
        }

        if ($metode_bayar === 'QRIS') {
            $uang_diterima = $total;
        }

        if ($uang_diterima < $total) {
            throw new Exception("Uang tunai kurang! Total belanja: Rp " . number_format($total, 0, ',', '.'));
        }

        $kembalian = $uang_diterima - $total;
        $kode = 'TRX-' . date('YmdHis');

        // Simpan Transaksi
        $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi, jenis_layanan, metode_bayar, total_belanja, uang_diterima, kembalian, kasir_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kode, $jenis_layanan, $metode_bayar, $total, $uang_diterima, $kembalian, $_SESSION['user']['id']]);
        $trx_id = $pdo->lastInsertId();

        // Simpan Detail & Kurangi Stok (FR-03)
        foreach ($detail_list as $d) {
            $pdo->prepare("INSERT INTO detail_transaksi (transaksi_id, menu_id, jumlah, subtotal) VALUES (?, ?, ?, ?)")
                ->execute([$trx_id, $d['menu_id'], $d['qty'], $d['subtotal']]);
            $pdo->prepare("UPDATE menu SET stok = stok - ? WHERE id = ?")
                ->execute([$d['qty'], $d['menu_id']]);
        }

        $pdo->commit();
        header("Location: struk.php?id=$trx_id"); // Lanjut ke cetak struk (FR-04)
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan = $e->getMessage();
        $tipe = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir Sistem - DPR Sempurna</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f8f9fa; }
        .nav { display: flex; justify-content: space-between; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-bottom: 16px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .alert { padding: 10px; background: #fce8e6; color: #c5221f; margin-bottom: 12px; border-radius: 4px; }
        .btn { padding: 10px 18px; background: #188038; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="nav">
        <div><strong>Mie Ayam & Bakso DPR Sempurna</strong> | Halo, <?= htmlspecialchars($_SESSION['user']['nama']) ?> (<?= $_SESSION['user']['role'] ?>)</div>
        <div>
            <a href="laporan.php">Laporan Penjualan</a> |
            <a href="logout.php">Keluar</a>
        </div>
    </div>

    <?php if ($pesan): ?><div class="alert"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>

    <form method="POST">
        <table>
            <thead>
                <tr><th>Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Jumlah Pesan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($menus as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['nama_menu']) ?></td>
                    <td><?= $m['kategori'] ?></td>
                    <td>Rp <?= number_format($m['harga'], 0, ',', '.') ?></td>
                    <td><?= $m['stok'] ?></td>
                    <td><input type="number" name="qty[<?= $m['id'] ?>]" min="0" max="<?= $m['stok'] ?>" value="0" style="width:70px;"></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <label>Jenis Layanan:
            <select name="jenis_layanan">
                <option value="Dine-in">Dine-in (Makan di Tempat)</option>
                <option value="Takeaway">Takeaway (Bawa Pulang)</option>
            </select>
        </label>
        &nbsp;&nbsp;
        <label>Metode Bayar:
            <select name="metode_bayar">
                <option value="Tunai">Tunai</option>
                <option value="QRIS">QRIS</option>
            </select>
        </label>
        &nbsp;&nbsp;
        <label>Uang Diterima (Rp):
            <input type="number" name="uang_diterima" value="0" required>
        </label>
        <br><br>
        <button type="submit" class="btn">Simpan & Cetak Struk</button>
    </form>
</body>
</html>
