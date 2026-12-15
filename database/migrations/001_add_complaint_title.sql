-- Run once on databases created before complaint titles were added.
USE laporwarkop;

ALTER TABLE complaints
    ADD COLUMN title VARCHAR(120) NULL AFTER category_id;

UPDATE complaints
SET title = 'Existing complaint'
WHERE title IS NULL OR title = '';

ALTER TABLE complaints
    MODIFY COLUMN title VARCHAR(120) NOT NULL;
