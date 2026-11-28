USE lapakkampus;

ALTER TABLE users
    ADD COLUMN username VARCHAR(30) NULL AFTER nama;

UPDATE users
SET username = CONCAT('user', id)
WHERE username IS NULL OR username = '';

ALTER TABLE users
    MODIFY username VARCHAR(30) NOT NULL,
    ADD UNIQUE KEY uq_users_username (username);

UPDATE users SET username = 'admin' WHERE email = 'admin@lapakkampus.local';
UPDATE users
SET nama = 'Yona',
    username = 'yona',
    nim = 'YONA2026',
    email = 'yona@lapakkampus.local',
    password = '$2y$10$1QDLR55ps8jmvf6mNsQwueZiJrI6GH4iSEe7nNdLcVf7srVhW9K/G'
WHERE email = 'demo@lapakkampus.local';
