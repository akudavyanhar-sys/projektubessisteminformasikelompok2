<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config/database.php';

$pdo = Database::connect();
$menus = $pdo->query("SELECT * FROM menu ORDER BY kategori, nama_menu")->fetchAll();
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $jenis_layanan = $_POST['jenis_layanan'] ?? 'Dine-in';
        $metode_bayar  = $_POST['metode_bayar'] ?? 'Tunai';
        $uang_diterima = filter_var($_POST['uang_diterima'], FILTER_VALIDATE_FLOAT);
        $items         = $_POST['qty'] ?? [];

        if ($metode_bayar === 'Tunai' && ($uang_diterima === false || $uang_diterima < 0)) {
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

        $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi, jenis_layanan, metode_bayar, total_belanja, uang_diterima, kembalian, kasir_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$kode, $jenis_layanan, $metode_bayar, $total, $uang_diterima, $kembalian, $_SESSION['user']['id']]);
        $trx_id = $pdo->lastInsertId();

        foreach ($detail_list as $d) {
            $pdo->prepare("INSERT INTO detail_transaksi (transaksi_id, menu_id, jumlah, subtotal) VALUES (?, ?, ?, ?)")
                ->execute([$trx_id, $d['menu_id'], $d['qty'], $d['subtotal']]);
            $pdo->prepare("UPDATE menu SET stok = stok - ? WHERE id = ?")
                ->execute([$d['qty'], $d['menu_id']]);
        }

        $pdo->commit();
        header("Location: struk.php?id=$trx_id");
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan = $e->getMessage();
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
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="text-2xl">🍜</span>
                <div>
                    <h1 class="font-bold text-stone-900 leading-tight">DPR Sempurna</h1>
                    <p class="text-xs text-stone-500">Halo, <?= htmlspecialchars($_SESSION['user']['nama']) ?> · <span class="uppercase font-semibold text-orange-600"><?= htmlspecialchars($_SESSION['user']['role']) ?></span></p>
                </div>
            </div>
            <nav class="flex items-center gap-2 sm:gap-3 text-sm font-medium">
                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                    <a href="menu.php" class="px-3 py-1.5 rounded-lg bg-orange-50 text-orange-700 hover:bg-orange-100 transition">🍲 Kelola Menu</a>
                <?php endif; ?>
                <a href="laporan.php" class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 transition">📊 Laporan</a>
                <a href="logout.php" class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-600 hover:bg-red-50 hover:text-red-600 transition">Keluar</a>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        <?php if ($pesan): ?>
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium flex items-center gap-2">
                <span>⚠️</span>
                <span><?= htmlspecialchars($pesan) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Daftar Menu -->
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <?php foreach ($menus as $m): ?>
                    <div class="bg-white rounded-2xl p-4 border border-stone-200 shadow-sm hover:border-orange-300 transition flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-orange-50 flex items-center justify-center text-2xl shrink-0">
                                    <?= $icons[$m['kategori']] ?? '🍽️' ?>
                                </div>
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-orange-600"><?= htmlspecialchars($m['kategori']) ?></span>
                                    <h3 class="font-semibold text-stone-900 leading-snug"><?= htmlspecialchars($m['nama_menu']) ?></h3>
                                    <p class="text-sm font-bold text-stone-700 mt-0.5">Rp <?= number_format($m['harga'], 0, ',', '.') ?></p>
                                </div>
                            </div>
                            <span class="text-xs px-2 py-1 rounded-full font-medium shrink-0 <?= $m['stok'] > 10 ? 'bg-emerald-50 text-emerald-700' : ($m['stok'] > 0 ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') ?>">
                                Stok: <?= $m['stok'] ?>
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-stone-100">
                            <span class="text-xs text-stone-500">Jumlah Pesan</span>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="ubahQty(<?= $m['id'] ?>, -1)"
                                    class="w-8 h-8 rounded-lg bg-stone-100 hover:bg-stone-200 font-bold text-stone-700 transition">−</button>
                                <input type="number" id="qty-<?= $m['id'] ?>" name="qty[<?= $m['id'] ?>]"
                                    data-harga="<?= $m['harga'] ?>" data-nama="<?= htmlspecialchars($m['nama_menu']) ?>"
                                    min="0" max="<?= $m['stok'] ?>" value="0" oninput="hitungTotal()"
                                    class="w-14 h-8 text-center rounded-lg border border-stone-300 font-semibold text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                                <button type="button" onclick="ubahQty(<?= $m['id'] ?>, 1)"
                                    class="w-8 h-8 rounded-lg bg-orange-100 hover:bg-orange-200 font-bold text-orange-700 transition">+</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Panel Pembayaran -->
            <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm lg:sticky lg:top-24 space-y-4">
                <h2 class="text-lg font-bold text-stone-900 border-b border-stone-100 pb-3">Ringkasan Pesanan</h2>

                <div id="list-keranjang" class="text-sm text-stone-500 space-y-2 max-h-48 overflow-y-auto">
                    <p class="italic text-stone-400">Belum ada menu dipilih.</p>
                </div>

                <div class="border-t border-dashed border-stone-300 pt-3 flex justify-between items-center">
                    <span class="text-sm font-medium text-stone-600">Total Belanja</span>
                    <span id="display-total" class="text-xl font-extrabold text-orange-600">Rp 0</span>
                </div>

                <div class="space-y-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Jenis Layanan</label>
                        <select name="jenis_layanan" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                            <option value="Dine-in">Dine-in (Makan di Tempat)</option>
                            <option value="Takeaway">Takeaway (Bawa Pulang)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Metode Pembayaran</label>
                        <select id="metode-bayar" name="metode_bayar" onchange="toggleUang()" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                            <option value="Tunai">Tunai</option>
                            <option value="QRIS">QRIS (Otomatis Pas)</option>
                        </select>
                    </div>

                    <div id="box-uang">
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Uang Diterima (Rp)</label>
                        <input type="number" id="uang-diterima" name="uang_diterima" value="0" min="0" oninput="hitungTotal()"
                            class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <p class="text-xs text-stone-500 mt-1.5 flex justify-between">
                            <span>Estimasi Kembalian:</span>
                            <span id="display-kembali" class="font-bold text-emerald-600">Rp 0</span>
                        </p>
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md hover:shadow-lg transition cursor-pointer">
                    Simpan & Cetak Struk
                </button>
            </div>
        </form>
    </main>

    <script>
        const fmt = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

        function ubahQty(id, delta) {
            const el = document.getElementById('qty-' + id);
            const max = parseInt(el.max) || 0;
            let val = (parseInt(el.value) || 0) + delta;
            if (val < 0) val = 0;
            if (val > max) val = max;
            el.value = val;
            hitungTotal();
        }

        function toggleUang() {
            const metode = document.getElementById('metode-bayar').value;
            document.getElementById('box-uang').style.display = metode === 'QRIS' ? 'none' : 'block';
            hitungTotal();
        }

        function hitungTotal() {
            const inputs = document.querySelectorAll('input[id^="qty-"]');
            const list = document.getElementById('list-keranjang');
            let total = 0;
            let html = '';

            inputs.forEach(inp => {
                const qty = parseInt(inp.value) || 0;
                if (qty > 0) {
                    const harga = parseFloat(inp.dataset.harga) || 0;
                    const sub = qty * harga;
                    total += sub;
                    html += `<div class="flex justify-between text-stone-700">
                        <span>${inp.dataset.nama} <span class="text-stone-400">x${qty}</span></span>
                        <span class="font-semibold">${fmt(sub)}</span>
                    </div>`;
                }
            });

            list.innerHTML = html || '<p class="italic text-stone-400">Belum ada menu dipilih.</p>';
            document.getElementById('display-total').textContent = fmt(total);

            const uang = parseFloat(document.getElementById('uang-diterima').value) || 0;
            const kembali = uang - total;
            const kEl = document.getElementById('display-kembali');
            kEl.textContent = kembali >= 0 ? fmt(kembali) : 'Kurang ' + fmt(Math.abs(kembali));
            kEl.className = kembali >= 0 ? 'font-bold text-emerald-600' : 'font-bold text-red-600';
        }
    </script>
</body>
</html>
