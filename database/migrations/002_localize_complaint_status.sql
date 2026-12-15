-- Run once on databases that still use new/in_progress/resolved status values.
USE laporwarkop;

ALTER TABLE complaints
    MODIFY COLUMN status ENUM('new', 'in_progress', 'resolved', 'menunggu', 'diproses', 'selesai')
    NOT NULL DEFAULT 'menunggu';

UPDATE complaints
SET status = CASE status
    WHEN 'new' THEN 'menunggu'
    WHEN 'in_progress' THEN 'diproses'
    WHEN 'resolved' THEN 'selesai'
    ELSE status
END;

ALTER TABLE complaints
    MODIFY COLUMN status ENUM('menunggu', 'diproses', 'selesai')
    NOT NULL DEFAULT 'menunggu';
