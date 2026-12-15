-- Run this once against your db_kontak database.
-- Creates the admin login table and seeds a default account.

CREATE TABLE IF EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admin (username, password)
VALUES ('admin', '$2y$12$pl1jcvmad5VwFaHUmvSs7uZZQS65C.SZMeCVxsfquRq8npoc5/ogG')
ON DUPLICATE KEY UPDATE username = VALUES(username);