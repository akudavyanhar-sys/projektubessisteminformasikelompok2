<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';
$pdo = Database::connect();

$harian = $pdo->query("
    SELECT DATE(tanggal) AS tgl, COUNT(*) AS jml_trx, SUM(total_belanja) AS omzet
    FROM transaksi GROUP BY DATE(tanggal) ORDER BY tgl DESC
")->fetchAll();

$terlaris = $pdo->query("
    SELECT m.nama_menu, SUM(d.jumlah) AS terjual, SUM(d.subtotal) AS pendapatan
    FROM detail_transaksi d JOIN menu m ON d.menu_id = m.id
    GROUP BY m.id ORDER BY terjual DESC
")->fetchAll();

$total_omzet = array_sum(array_column($harian, 'omzet'));
$total_trx   = array_sum(array_column($harian, 'jml_trx'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - DPR Sempurna</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 min-h-screen text-stone-800">
    <header class="bg-white border-b border-stone-200 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <h1 class="font-bold text-stone-900">📊 Laporan Penjualan</h1>
            <a href="pos.php" class="px-3 py-1.5 rounded-lg bg-orange-50 text-orange-700 hover:bg-orange-100 text-sm font-medium transition">← Kembali ke Kasir</a>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <!-- Ringkasan Cepat -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Pendapatan Tercatat</p>
                <p class="text-2xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($total_omzet, 0, ',', '.') ?></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Transaksi</p>
                <p class="text-2xl font-extrabold text-orange-600 mt-1"><?= number_format($total_trx, 0, ',', '.') ?> Transaksi</p>
            </div>
        </div>

        <!-- Tabel Harian -->
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100">
                <h2 class="font-bold text-stone-900">Laporan Penjualan Harian</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-stone-50 text-stone-600 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Jumlah Transaksi</th>
                            <th class="px-5 py-3 text-right">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <?php foreach ($harian as $h): ?>
                        <tr class="hover:bg-stone-50">
                            <td class="px-5 py-3 font-medium"><?= htmlspecialchars($h['tgl']) ?></td>
                            <td class="px-5 py-3"><?= $h['jml_trx'] ?></td>
                            <td class="px-5 py-3 text-right font-semibold text-emerald-700">Rp <?= number_format($h['omzet'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($harian)): ?>
                        <tr><td colspan="3" class="px-5 py-6 text-center text-stone-400">Belum ada data transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Menu Terlaris -->
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100">
                <h2 class="font-bold text-stone-900">Menu Terlaris (Best-Selling Menu)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-stone-50 text-stone-600 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Nama Menu</th>
                            <th class="px-5 py-3">Porsi Terjual</th>
                            <th class="px-5 py-3 text-right">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <?php foreach ($terlaris as $l): ?>
                        <tr class="hover:bg-stone-50">
                            <td class="px-5 py-3 font-medium"><?= htmlspecialchars($l['nama_menu']) ?></td>
                            <td class="px-5 py-3"><span class="px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 font-semibold"><?= $l['terjual'] ?></span></td>
                            <td class="px-5 py-3 text-right font-semibold text-stone-800">Rp <?= number_format($l['pendapatan'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($terlaris)): ?>
                        <tr><td colspan="3" class="px-5 py-6 text-center text-stone-400">Belum ada data penjualan menu.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
