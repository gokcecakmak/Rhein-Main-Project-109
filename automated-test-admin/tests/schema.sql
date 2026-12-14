-- Test veritabanı şeması.
-- Projedeki init.sql dosyasının CREATE TABLE kısımlarının birebir kopyası
-- (örnek veriler hariç; testler kendi verilerini kendileri ekler).
-- init.sql'de bir tablo ya da sütun değişirse bu dosyayı da güncelle.

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS seminars;
DROP TABLE IF EXISTS people;

CREATE TABLE seminars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    speaker VARCHAR(100) NOT NULL,
    starts_at DATETIME NOT NULL,
    location VARCHAR(200) NOT NULL,
    abstract TEXT,
    hidden TINYINT(1) NOT NULL DEFAULT 0
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE people (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(100) NOT NULL,
    former TINYINT(1) NOT NULL DEFAULT 0
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_address, attempted_at),
    INDEX idx_attempted_at (attempted_at)
) DEFAULT CHARSET=utf8mb4;
