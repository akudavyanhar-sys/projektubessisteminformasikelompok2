<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $pdo = Database::connect();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
                'nama' => $user['nama_lengkap']
            ];
            header('Location: pos.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login POS - Mie Ayam & Bakso DPR Sempurna</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-amber-50 via-orange-50 to-stone-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-orange-100 overflow-hidden">
        <div class="bg-gradient-to-r from-orange-600 to-amber-500 p-6 text-white text-center">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-white/20 text-3xl mb-3">🍜</div>
            <h1 class="text-xl font-bold tracking-tight">Mie Ayam & Bakso</h1>
            <p class="text-orange-100 text-sm font-medium">DPR Sempurna — Sistem Kasir POS</p>
        </div>

        <div class="p-6 sm:p-8">
            <?php if ($error): ?>
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                    <span>⚠️</span>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Username</label>
                    <input type="text" name="username" placeholder="Masukkan username" required
                        class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1">Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required
                        class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition">
                </div>
                <button type="submit"
                    class="w-full py-2.5 px-4 bg-orange-600 hover:bg-orange-700 text-white font-semibold rounded-xl shadow-md hover:shadow-lg transition cursor-pointer">
                    Masuk ke Kasir
                </button>
            </form>
        </div>
        <div class="bg-stone-50 px-6 py-3 text-center text-xs text-stone-500 border-t border-stone-100">
            Jl. Bumi Manti III No. 29A, Kampung Baru, Kedaton
        </div>
    </div>
</body>
</html>
