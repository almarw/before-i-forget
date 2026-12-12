-- =========================================================
--  Before I Forget — UPDATE your EXISTING database
--  phpMyAdmin → choose your database → SQL tab → paste → Go
-- =========================================================

-- 1) Time capsules: the date a sealed memory opens
ALTER TABLE memories
    ADD COLUMN unlock_date DATE NULL DEFAULT NULL AFTER memory_date;

-- 2) Faster dashboard / calendar queries
ALTER TABLE memories
    ADD INDEX idx_user_date (user_id, memory_date);

-- 3) The same memory can't be favorited twice
--    (if this line gives a "Duplicate entry" error, delete the duplicate
--     rows from the favorites table first, then run it again)
ALTER TABLE favorites
    ADD UNIQUE KEY uniq_user_memory (user_id, memory_id);
