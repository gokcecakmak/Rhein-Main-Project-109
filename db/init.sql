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

-- Example seminars: past and future, all three cities, three types, one hidden.
-- Future dates are in 2027 so that the list of upcoming seminars does not run empty soon.
INSERT INTO seminars (type, title, subtitle, speaker, starts_at, ends_at, city, location, room, abstract, hidden) VALUES
('Oberseminar', 'Example Talk on Markov Chains', NULL, 'Dr. Tom Example (TU Darmstadt)', '2027-01-14 16:15:00', '2027-01-14 17:30:00', 'Darmstadt', 'TU Darmstadt, Schlossgartenstr. 7', 'S2|15 Room 201', 'Short example abstract.', 0),
('Rhein-Main-Colloquium', 'Example Colloquium on Probability', 'Two talks and a coffee break', 'Prof. Lena Example (JGU Mainz); Dr. Ben Example (Goethe University Frankfurt)', '2027-01-28 15:00:00', '2027-01-28 18:00:00', 'Mainz', 'JGU Mainz, Staudingerweg 9', 'Room 05-432', 'Short example abstract.\nSecond line of the abstract.', 0),
('Workshop', 'Example Workshop on Time Series', NULL, 'Dr. Jan Example (Goethe University Frankfurt)', '2027-02-11 09:30:00', '2027-02-11 16:00:00', 'Frankfurt', 'Goethe University Frankfurt, Robert-Mayer-Str. 10', 'Room 711', 'Short example abstract.', 0),
('Oberseminar', 'Example Talk on Random Walks', NULL, 'Dr. Anna Example (TU Darmstadt)', '2027-03-04 16:15:00', NULL, 'Darmstadt', 'TU Darmstadt, Schlossgartenstr. 7', 'S2|15 Room 201', 'Short example abstract.', 0),
('Rhein-Main-Colloquium', 'Example Colloquium on Statistics', NULL, 'Prof. Max Example (Goethe University Frankfurt)', '2027-04-22 16:00:00', NULL, 'Frankfurt', 'Goethe University Frankfurt, Robert-Mayer-Str. 10', NULL, 'Short example abstract.', 0),
('Workshop', 'Example Summer Workshop', NULL, 'Dr. Mia Example (JGU Mainz)', '2027-06-17 10:00:00', '2027-06-18 15:00:00', 'Mainz', 'JGU Mainz, Staudingerweg 9', NULL, 'Short example abstract.', 0),
('Oberseminar', 'Past Example Talk on Statistics', NULL, 'Prof. Paul Example (TU Darmstadt)', '2026-11-05 16:15:00', NULL, 'Darmstadt', 'TU Darmstadt, Schlossgartenstr. 7', 'S2|15 Room 201', 'Short example abstract.', 0),
('Rhein-Main-Colloquium', 'Past Example Colloquium', NULL, 'Prof. Leo Example (Goethe University Frankfurt)', '2026-11-12 16:00:00', NULL, 'Frankfurt', 'Goethe University Frankfurt, Robert-Mayer-Str. 10', NULL, 'Short example abstract.', 0),
('Workshop', 'Past Example Workshop', NULL, 'Dr. Mia Example (JGU Mainz)', '2026-09-24 10:00:00', '2026-09-24 16:00:00', 'Mainz', 'JGU Mainz, Staudingerweg 9', NULL, 'Short example abstract.', 0),
('Oberseminar', 'Old Example Talk from the Archive', NULL, 'Dr. Old Example (TU Darmstadt)', '2018-05-17 16:15:00', NULL, 'Darmstadt', 'TU Darmstadt, Schlossgartenstr. 7', NULL, 'Short example abstract.', 0),
('Rhein-Main-Colloquium', 'Very Old Example Colloquium', NULL, 'Prof. Early Example (JGU Mainz)', '2003-02-06 16:00:00', NULL, 'Mainz', 'JGU Mainz', NULL, 'Short example abstract.', 0),
('Oberseminar', 'Hidden Example Talk', NULL, 'Dr. Hidden Example', '2027-02-25 16:15:00', NULL, 'Darmstadt', 'TU Darmstadt, Schlossgartenstr. 7', 'S2|15 Room 201', 'This seminar is hidden on purpose.', 1);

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
