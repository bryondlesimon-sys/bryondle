DROP DATABASE IF EXISTS db_perpustakaan;
CREATE DATABASE db_perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_perpustakaan;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$uvQpYfRhAvQYKWDJnidzJuDP9rlM3u3kq6FNz2SMocfJAPhFQ1KB2', 'admin'),
('Bryondle', '$2y$10$XHcMtbUF.ltpcFIC7XR9CezsZGbpXO28TV.Y7v2s8oBiBHL.zwC.a', 'user'),
('Simon', '$2y$10$5OE8GgrWE6RvAW6uhzsI7.VFNFzdewDl6OO3fA2GtblzrJlx0hdDm', 'user');

CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    deskripsi TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO kategori (nama_kategori, deskripsi) VALUES 
('Novel', 'Buku fiksi dalam bentuk prosa panjang'),
('Dystopian', 'Karya fiksi dengan dunia yang buruk'),
('Romantis', 'Buku yang berfokus pada cerita cinta'),
('Misteri', 'Buku yang penuh dengan teka-teki'),
('Pendidikan', 'Buku untuk keperluan pendidikan'),
('Biografi', 'Cerita hidup tokoh terkenal'),
('Sains', 'Buku tentang ilmu pengetahuan alam');

CREATE TABLE penulis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_penulis VARCHAR(255) NOT NULL,
    tahun_lahir YEAR,
    negara VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO penulis (nama_penulis, tahun_lahir, negara) VALUES 
('F. Scott Fitzgerald', 1896, 'USA'),
('Harper Lee', 1926, 'USA'),
('George Orwell', 1903, 'UK'),
('J.D. Salinger', 1919, 'USA'),
('Jane Austen', 1775, 'UK'),
('Agatha Christie', 1890, 'UK'),
('Stephen King', 1947, 'USA');

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    id_penulis INT,
    id_kategori INT,
    isbn VARCHAR(20) UNIQUE,
    tahun_terbit YEAR,
    penerbit VARCHAR(255),
    stok INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_penulis) REFERENCES penulis(id) ON DELETE SET NULL,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO books (judul, id_penulis, id_kategori, isbn, tahun_terbit, penerbit, stok) VALUES 
('The Great Gatsby', 1, 1, '978-0-7432-7356-5', 1925, 'Scribner', 5),
('To Kill a Mockingbird', 2, 1, '978-0-06-112008-4', 1960, 'J.B. Lippincott', 3),
('1984', 3, 2, '978-0-451-52493-2', 1949, 'Secker & Warburg', 4),
('The Catcher in the Rye', 4, 1, '978-0-316-76948-0', 1951, 'Little, Brown', 2),
('Pride and Prejudice', 5, 3, '978-0-14-143951-8', 1813, 'T. Egerton', 6),
('Murder on the Orient Express', 6, 4, '978-0-062-07352-5', 1934, 'Collins Crime Club', 4),
('The Shining', 7, 4, '978-0-385-12167-5', 1977, 'Doubleday', 3);

CREATE TABLE anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    kelas VARCHAR(50),
    jenis_kelamin ENUM('Laki-laki', 'Perempuan'),
    alamat TEXT,
    no_telepon VARCHAR(15),
    email VARCHAR(255),
    tanggal_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO anggota (nama, kelas, jenis_kelamin, alamat, no_telepon, email, status) VALUES 
('Bryondle', 'F+ PPLG', 'Laki-laki', 'Jl. Merdeka No. 10', '08123456789', 'bryondle@example.com', 'aktif'),
('Simon', 'F PPLG', 'Laki-laki', 'Jl. Sudirman No. 15', '08198765432', 'simon@example.com', 'aktif');

CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_anggota INT NOT NULL,
    id_buku INT NOT NULL,
    tanggal_pinjam DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_kembali DATETIME,
    status ENUM('dipinjam', 'dikembalikan', 'hilang') DEFAULT 'dipinjam',
    denda INT DEFAULT 0,
    catatan TEXT,
    FOREIGN KEY (id_anggota) REFERENCES anggota(id) ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO transaksi (id_anggota, id_buku, tanggal_pinjam, tanggal_kembali, status, denda) VALUES 
(1, 1, '2026-04-01 10:00:00', '2026-04-10 14:30:00', 'dikembalikan', 0),
(1, 2, '2026-04-05 11:00:00', NULL, 'dipinjam', 0),
(2, 3, '2026-04-02 09:00:00', '2026-04-11 15:00:00', 'dikembalikan', 0),
(2, 4, '2026-04-08 13:00:00', NULL, 'dipinjam', 0),
(3, 5, '2026-04-03 10:30:00', '2026-04-12 16:00:00', 'dikembalikan', 0),
(4, 6, '2026-04-04 14:00:00', NULL, 'dipinjam', 0),
(5, 7, '2026-04-06 10:00:00', NULL, 'dipinjam', 0);

CREATE VIEW v_peminjaman_aktif AS
SELECT 
    t.id as id_transaksi,
    a.nama as nama_anggota,
    a.kelas,
    b.judul as judul_buku,
    p.nama_penulis,
    t.tanggal_pinjam,
    DATEDIFF(NOW(), t.tanggal_pinjam) as hari_di_pinjam
FROM transaksi t
JOIN anggota a ON t.id_anggota = a.id
JOIN books b ON t.id_buku = b.id
JOIN penulis p ON b.id_penulis = p.id
WHERE t.status = 'dipinjam'
ORDER BY t.tanggal_pinjam ASC;

CREATE INDEX idx_books_kategori ON books(id_kategori);
CREATE INDEX idx_books_penulis ON books(id_penulis);
CREATE INDEX idx_transaksi_anggota ON transaksi(id_anggota);
CREATE INDEX idx_transaksi_buku ON transaksi(id_buku);
CREATE INDEX idx_transaksi_status ON transaksi(status);
CREATE INDEX idx_users_username ON users(username);
