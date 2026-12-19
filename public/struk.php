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
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= htmlspecialchars($t['kode_transaksi']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .receipt { box-shadow: none !important; border: none !important; margin: 0 auto !important; }
        }
    </style>
</head>
<body class="bg-stone-100 min-h-screen flex flex-col items-center justify-center p-4">
    <div class="receipt w-full max-w-[320px] bg-white rounded-2xl shadow-lg border border-stone-200 p-6 font-mono text-xs text-stone-800">
        <div class="text-center mb-3">
            <h2 class="text-sm font-bold tracking-wide">MIE AYAM & BAKSO DPR SEMPURNA</h2>
            <p class="text-[11px] text-stone-500">Jl. Bumi Manti III No. 29A, Kedaton</p>
        </div>
        <div class="border-t border-dashed border-stone-400 my-3"></div>
        <div class="space-y-1 text-[11px]">
            <div class="flex justify-between"><span>No</span><span><?= htmlspecialchars($t['kode_transaksi']) ?></span></div>
            <div class="flex justify-between"><span>Tgl</span><span><?= htmlspecialchars($t['tanggal']) ?></span></div>
            <div class="flex justify-between"><span>Kasir</span><span><?= htmlspecialchars($t['nama_lengkap']) ?></span></div>
            <div class="flex justify-between"><span>Layanan</span><span><?= htmlspecialchars($t['jenis_layanan']) ?> · <?= htmlspecialchars($t['metode_bayar']) ?></span></div>
        </div>
        <div class="border-t border-dashed border-stone-400 my-3"></div>
        <div class="space-y-1.5">
            <?php foreach ($items as $i): ?>
                <div class="flex justify-between">
                    <span><?= htmlspecialchars($i['nama_menu']) ?> x<?= $i['jumlah'] ?></span>
                    <span>Rp <?= number_format($i['subtotal'], 0, ',', '.') ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="border-t border-dashed border-stone-400 my-3"></div>
        <div class="space-y-1">
            <div class="flex justify-between font-bold text-sm"><span>TOTAL</span><span>Rp <?= number_format($t['total_belanja'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between"><span>Bayar</span><span>Rp <?= number_format($t['uang_diterima'], 0, ',', '.') ?></span></div>
            <div class="flex justify-between"><span>Kembali</span><span>Rp <?= number_format($t['kembalian'], 0, ',', '.') ?></span></div>
        </div>
        <div class="border-t border-dashed border-stone-400 my-3"></div>
        <p class="text-center text-[11px] text-stone-500">Terima Kasih Atas Kunjungan Anda!</p>
    </div>

    <div class="no-print mt-5 flex gap-3">
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow cursor-pointer">
            🖨️ Cetak Struk
        </button>
        <a href="pos.php" class="px-4 py-2 rounded-xl bg-white hover:bg-stone-50 text-stone-700 border border-stone-300 text-sm font-semibold shadow-sm">
            ← Kembali ke Kasir
        </a>
    </div>
</body>
</html>
