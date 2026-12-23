-- Database schema and example data for local development.
-- MariaDB runs this file once, when the database volume is created.
-- After changing it, run: docker compose down -v && docker compose up --build -d
-- If a table or column changes here, update admin-tests/tests/schema.sql too.

CREATE TABLE seminars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    legacy_id INT NULL UNIQUE,              -- event number from the old website (CSV import)
    type VARCHAR(50) NOT NULL,              -- e.g. Oberseminar, Rhein-Main-Colloquium, Workshop
    title VARCHAR(255) NOT NULL,
    subtitle VARCHAR(255) NULL,
    speaker TEXT NOT NULL,                  -- one or more speakers, with affiliation
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NULL,
    city VARCHAR(20) NULL,                  -- Darmstadt, Frankfurt, Mainz or Other (for the location filter)
    location VARCHAR(200) NOT NULL,         -- full address / building
    room VARCHAR(100) NULL,
    abstract TEXT,
    hidden TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_starts_at (starts_at),
    INDEX idx_city (city)
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE people (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    title VARCHAR(100) NULL,                -- e.g. Prof. Dr.
    location VARCHAR(100) NOT NULL,         -- Darmstadt, Frankfurt or Mainz
    photo VARCHAR(255) NULL,                -- file name in src/img/people/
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


-- Example people (fictional): current and former, all three cities.
INSERT INTO people (name, title, location, photo, former) VALUES
('Anna Example', 'Dr.', 'Darmstadt', NULL, 0),
('Paul Example', 'Prof. Dr.', 'Darmstadt', NULL, 0),
('Max Example', 'Prof. Dr.', 'Frankfurt', NULL, 0),
('Ben Example', 'Dr.', 'Frankfurt', NULL, 0),
('Eva Example', 'Dr.', 'Mainz', NULL, 0),
('Old Example', 'Prof. Dr.', 'Darmstadt', NULL, 1);

-- Example account for testing the login only. Password: example-password
INSERT INTO users (username, password_hash) VALUES
('secretary', '$2y$10$4tUZx4dEzeZlhe.Acqo3eeXKGpNNl3fCipSiVBWW6B4cTtb4Ccj5S');
