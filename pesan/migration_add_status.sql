-- Run this once against your db_kontak database (e.g. via phpMyAdmin's SQL tab).
-- Adds a status column to track read/unread/archived state.
-- Existing rows default to 'unread' so nothing already in the table gets lost.

ALTER TABLE pesan_kontak
ADD COLUMN status ENUM('unread', 'read', 'archived') NOT NULL DEFAULT 'unread';
