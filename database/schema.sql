CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL, -- BCrypt (NFR-02)
    role ENUM('admin', 'kasir') NOT NULL, -- RBAC (NFR-02)
    nama_lengkap VARCHAR(100) NOT NULL
);

CREATE TABLE menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(100) NOT NULL,
    kategori ENUM('Mie Ayam', 'Bakso', 'Minuman', 'Topping') NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0
);

CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) UNIQUE NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    jenis_layanan ENUM('Dine-in', 'Takeaway') NOT NULL,
    metode_bayar ENUM('Tunai', 'QRIS') NOT NULL,
    total_belanja DECIMAL(10,2) NOT NULL,
    uang_diterima DECIMAL(10,2) NOT NULL,
    kembalian DECIMAL(10,2) NOT NULL,
    kasir_id INT NOT NULL,
    FOREIGN KEY (kasir_id) REFERENCES users(id)
);

CREATE TABLE detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    menu_id INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menu(id)
);

-- Data Awal (Password default: "admin123" dan "kasir123" menggunakan BCrypt)
INSERT INTO users (username, password_hash, role, nama_lengkap) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Bapak Saean'),
('kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 'Kasir DPR Sempurna');

INSERT INTO menu (nama_menu, kategori, harga, stok) VALUES
('Mie Ayam Original', 'Mie Ayam', 12000, 50),
('Mie Ayam Jamur', 'Mie Ayam', 13000, 45),
('Mie Yamin Manis', 'Mie Ayam', 14000, 30),
('Mie Ayam Bakso', 'Mie Ayam', 15000, 40),
('Bakso Urat Spesial', 'Bakso', 15000, 35),
('Bakso Urat Pedas', 'Bakso', 16000, 30),
('Bakso Pentol', 'Bakso', 12000, 60),
('Bakso Judes', 'Bakso', 13000, 50),
('Bakso Telur Asin', 'Bakso', 14000, 40),
('Bakso Iga Sapi', 'Bakso', 16000, 30),
('Bakso Keju', 'Bakso', 17000, 25),
('Bakso Mozarella', 'Bakso', 18000, 20),
('Bakso Lava', 'Bakso', 19000, 15),
('Ekstra Bakso Pentol', 'Topping', 5000, 60),
('Ekstra Pangsit Goreng', 'Topping', 4000, 100),
('Ekstra Pangsit Rebus', 'Topping', 3000, 80),
('Es Teh Manis', 'Minuman', 4000, 80),
('Es Teh Tawar', 'Minuman', 3000, 100),
('Es Kacang Merah', 'Minuman', 6000, 70),
('Es Cincau', 'Minuman', 5000, 90),
('Es Jeruk', 'Minuman', 7000, 60),
('Es Dawet', 'Minuman', 8000, 50),
('Es Campur', 'Minuman', 9000, 40),
('Es Teler', 'Minuman', 10000, 30),
('Es Teler Durian', 'Minuman', 12000, 20),
('Fresh Tea', 'Minuman', 5000, 100),
('Air Putih', 'Minuman', 2000, 200);