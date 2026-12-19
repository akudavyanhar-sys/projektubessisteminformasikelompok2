<?php
session_start();
// NFR-02: Hanya Admin yang boleh mengakses halaman ini
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    die('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><script src="https://cdn.tailwindcss.com"></script></head>
    <body class="bg-stone-100 min-h-screen flex items-center justify-center p-4">
        <div class="bg-white p-6 rounded-2xl shadow border border-stone-200 text-center max-w-sm">
            <div class="text-4xl mb-2">🔒</div>
            <h2 class="font-bold text-stone-900 text-lg">Akses Ditolak</h2>
            <p class="text-sm text-stone-500 mt-1 mb-4">Halaman kelola menu hanya dapat diakses oleh Admin.</p>
            <a href="pos.php" class="inline-block px-4 py-2 rounded-xl bg-orange-600 text-white text-sm font-semibold">Kembali ke Kasir</a>
        </div>
    </body></html>');
}

require_once __DIR__ . '/../config/database.php';
$pdo = Database::connect();

$pesan = '';
$tipe  = '';
$edit_data = null;

// --- PROSES HAPUS ---
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    try {
        $stmt = $pdo->prepare("DELETE FROM menu WHERE id = ?");
        $stmt->execute([$id_hapus]);
        $pesan = 'Menu berhasil dihapus.';
        $tipe  = 'sukses';
    } catch (PDOException $e) {
        // NFR-03: Tangani Foreign Key constraint jika menu sudah pernah dipakai transaksi
        $pesan = 'Menu tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi.';
        $tipe  = 'error';
    }
}

// --- PROSES TAMBAH / UBAH ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = (int)($_POST['id'] ?? 0);
    $nama_menu = trim($_POST['nama_menu'] ?? '');
    $kategori  = $_POST['kategori'] ?? 'Mie Ayam';
    $harga     = filter_var($_POST['harga'] ?? '', FILTER_VALIDATE_FLOAT);
    $stok      = filter_var($_POST['stok'] ?? '', FILTER_VALIDATE_INT);

    $kategori_valid = ['Mie Ayam', 'Bakso', 'Minuman', 'Topping'];

    if ($nama_menu === '' || !in_array($kategori, $kategori_valid, true)) {
        $pesan = 'Nama menu dan kategori wajib diisi dengan benar.';
        $tipe  = 'error';
    } elseif ($harga === false || $harga < 0 || $stok === false || $stok < 0) {
        $pesan = 'Harga dan stok harus berupa angka valid (minimal 0).';
        $tipe  = 'error';
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE menu SET nama_menu = ?, kategori = ?, harga = ?, stok = ? WHERE id = ?");
                $stmt->execute([$nama_menu, $kategori, $harga, $stok, $id]);
                $pesan = 'Data menu berhasil diperbarui.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO menu (nama_menu, kategori, harga, stok) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_menu, $kategori, $harga, $stok]);
                $pesan = 'Menu baru berhasil ditambahkan.';
            }
            $tipe = 'sukses';
        } catch (PDOException $e) {
            error_log("Menu CRUD Error: " . $e->getMessage());
            $pesan = 'Terjadi kesalahan saat menyimpan data menu.';
            $tipe  = 'error';
        }
    }
}

// --- AMBIL DATA UNTUK FORM EDIT ---
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ?");
    $stmt->execute([$id_edit]);
    $edit_data = $stmt->fetch();
}

// --- PENCARIAN & TAMPIL DATA ---
$cari = trim($_GET['q'] ?? '');
if ($cari !== '') {
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE nama_menu LIKE ? OR kategori LIKE ? ORDER BY kategori, nama_menu");
    $like = "%$cari%";
    $stmt->execute([$like, $like]);
    $menus = $stmt->fetchAll();
} else {
    $menus = $pdo->query("SELECT * FROM menu ORDER BY kategori, nama_menu")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - DPR Sempurna</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 min-h-screen text-stone-800">
    <header class="bg-white border-b border-stone-200 sticky top-0 z-10 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div>
                <h1 class="font-bold text-stone-900">🍲 Kelola Menu (Admin)</h1>
                <p class="text-xs text-stone-500">Mie Ayam & Bakso DPR Sempurna</p>
            </div>
            <nav class="flex items-center gap-2 text-sm font-medium">
                <a href="pos.php" class="px-3 py-1.5 rounded-lg bg-orange-50 text-orange-700 hover:bg-orange-100 transition">Kasir</a>
                <a href="laporan.php" class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 transition">Laporan</a>
                <a href="logout.php" class="px-3 py-1.5 rounded-lg bg-stone-100 text-stone-600 hover:bg-red-50 hover:text-red-600 transition">Keluar</a>
            </nav>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        <?php if ($pesan): ?>
            <div class="p-4 rounded-xl border text-sm font-medium flex items-center gap-2 <?= $tipe === 'sukses' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-red-50 border-red-200 text-red-700' ?>">
                <span><?= $tipe === 'sukses' ? '✅' : '⚠️' ?></span>
                <span><?= htmlspecialchars($pesan) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Form Tambah / Ubah Menu -->
            <div class="bg-white rounded-2xl p-5 border border-stone-200 shadow-sm">
                <h2 class="font-bold text-stone-900 mb-4 pb-2 border-b border-stone-100">
                    <?= $edit_data ? '✏️ Ubah Menu' : '➕ Tambah Menu Baru' ?>
                </h2>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="id" value="<?= $edit_data['id'] ?? 0 ?>">

                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Nama Menu</label>
                        <input type="text" name="nama_menu" required placeholder="Contoh: Mie Ayam Pangsit"
                            value="<?= htmlspecialchars($edit_data['nama_menu'] ?? '') ?>"
                            class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Kategori</label>
                        <select name="kategori" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                            <?php foreach (['Mie Ayam', 'Bakso', 'Minuman', 'Topping'] as $kat): ?>
                                <option value="<?= $kat ?>" <?= (($edit_data['kategori'] ?? '') === $kat) ? 'selected' : '' ?>><?= $kat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-600 mb-1">Harga (Rp)</label>
                            <input type="number" name="harga" min="0" step="100" required
                                value="<?= htmlspecialchars($edit_data['harga'] ?? '') ?>"
                                class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-600 mb-1">Stok</label>
                            <input type="number" name="stok" min="0" required
                                value="<?= htmlspecialchars($edit_data['stok'] ?? '') ?>"
                                class="w-full px-3 py-2 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                        </div>
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold shadow cursor-pointer transition">
                            <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Menu' ?>
                        </button>
                        <?php if ($edit_data): ?>
                            <a href="menu.php" class="px-4 py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-sm font-semibold transition">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabel & Pencarian Menu -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 class="font-bold text-stone-900">Daftar Menu (<?= count($menus) ?>)</h2>
                    <form method="GET" class="flex gap-2">
                        <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari nama / kategori..."
                            class="px-3 py-1.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-stone-800 hover:bg-stone-900 text-white text-sm font-medium cursor-pointer">Cari</button>
                        <?php if ($cari !== ''): ?>
                            <a href="menu.php" class="px-3 py-1.5 rounded-xl bg-stone-100 text-stone-600 text-sm font-medium">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-stone-50 text-stone-600 text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3">Nama Menu</th>
                                <th class="px-5 py-3">Kategori</th>
                                <th class="px-5 py-3">Harga</th>
                                <th class="px-5 py-3">Stok</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <?php foreach ($menus as $m): ?>
                            <tr class="hover:bg-stone-50">
                                <td class="px-5 py-3 font-medium text-stone-900"><?= htmlspecialchars($m['nama_menu']) ?></td>
                                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 text-xs font-semibold"><?= htmlspecialchars($m['kategori']) ?></span></td>
                                <td class="px-5 py-3">Rp <?= number_format($m['harga'], 0, ',', '.') ?></td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $m['stok'] > 10 ? 'bg-emerald-50 text-emerald-700' : ($m['stok'] > 0 ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') ?>">
                                        <?= $m['stok'] ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="menu.php?edit=<?= $m['id'] ?>" class="text-blue-600 hover:underline font-medium text-xs">Ubah</a>
                                    <a href="menu.php?hapus=<?= $m['id'] ?>" onclick="return confirm('Yakin ingin menghapus menu ini?')" class="text-red-600 hover:underline font-medium text-xs">Hapus</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($menus)): ?>
                            <tr><td colspan="5" class="px-5 py-6 text-center text-stone-400">Data menu tidak ditemukan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
