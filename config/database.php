<?php
class Database {
    public static function connect() {
        $host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'localhost');
        $db   = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'db_kasir');
        $user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
        $pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? '');
        $port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '4000');

        try {
            $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Wajib untuk TiDB Cloud (SSL/TLS)
                PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-bundle.crt',
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
            ];
            return new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            // Kirim pesan asli ke Vercel Logs untuk debugging
            error_log("DB Connection Error: " . $e->getMessage());
            // NFR-03: Pesan tetap ramah untuk pengguna
            die("Maaf, sistem sedang gagal terhubung ke basis data. Silakan coba beberapa saat lagi.");
        }
    }
}
?>
