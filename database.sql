-- Database: project_iti
-- Engine: InnoDB, Charset: utf8mb4

-- Safe create database
CREATE DATABASE IF NOT EXISTS `project_iti` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `project_iti`;

-- Drop in dependency order (comments -> posts -> users)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Users (User)
CREATE TABLE `users` (
  `uid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `profile_image` VARCHAR(255) NULL,
  `gender` ENUM('male','female','other') NULL,
  `address` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`uid`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Posts (Post) - written by a User
CREATE TABLE `posts` (
  `pid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `image_path` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pid`),
  KEY `idx_posts_uid` (`uid`),
  CONSTRAINT `fk_posts_user`
    FOREIGN KEY (`uid`) REFERENCES `users` (`uid`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comments (Comment) - made by a User on a Post
CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pid` INT UNSIGNED NOT NULL,
  `uid` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_pid` (`pid`),
  KEY `idx_comments_uid` (`uid`),
  CONSTRAINT `fk_comments_post`
    FOREIGN KEY (`pid`) REFERENCES `posts` (`pid`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user`
    FOREIGN KEY (`uid`) REFERENCES `users` (`uid`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data (optional)
-- password for both sample users is: 123456
INSERT INTO `users` (`name`, `email`, `password_hash`, `gender`, `address`) VALUES
('Alice Johnson', 'alice@example.com', '$2y$10$Ew0o2T6b5s7m5xq2g0H2.OX6l5S2x5hYjGgE1y8pQf9yq1wJ7yXvG', 'female', '123 Main St'),
('Bob Smith', 'bob@example.com', '$2y$10$Ew0o2T6b5s7m5xq2g0H2.OX6l5S2x5hYjGgE1y8pQf9yq1wJ7yXvG', 'male', '456 Oak Ave');

INSERT INTO `posts` (`uid`, `title`, `body`) VALUES
(1, 'Hello World', 'This is the first post body.'),
(2, 'Second Post', 'Another example post body.');

INSERT INTO `comments` (`pid`, `uid`, `body`) VALUES
(1, 2, 'Nice first post!'),
(1, 1, 'Thanks!'),
(2, 1, 'Great read.');

-- Useful views (optional)
CREATE OR REPLACE VIEW `v_posts_with_author` AS
SELECT p.pid, p.title, p.body, p.created_at, u.uid AS author_id, u.name AS author_name
FROM posts p
JOIN users u ON u.uid = p.uid;

CREATE OR REPLACE VIEW `v_comments_full` AS
SELECT c.id AS comment_id, c.body AS comment_body, c.created_at,
       p.pid, p.title AS post_title,
       u.uid AS commenter_id, u.name AS commenter_name
FROM comments c
JOIN posts p ON p.pid = c.pid
JOIN users u ON u.uid = c.uid;


