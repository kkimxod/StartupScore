-- StartupScore, лабораторная 2. MySQL 8.0+
CREATE DATABASE IF NOT EXISTS startupscore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE startupscore;

DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS startups;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    CONSTRAINT uq_categories_name UNIQUE (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE startups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    founded_year SMALLINT UNSIGNED NOT NULL,
    website VARCHAR(255) NOT NULL,
    is_demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_startups_name UNIQUE (name),
    CONSTRAINT fk_startups_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE evaluations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    startup_id INT UNSIGNED NOT NULL,
    financial DECIMAL(5,2) NOT NULL,
    market DECIMAL(5,2) NOT NULL,
    team DECIMAL(5,2) NOT NULL,
    innovation DECIMAL(5,2) NOT NULL,
    competitiveness DECIMAL(5,2) NOT NULL,
    scalability DECIMAL(5,2) NOT NULL,
    risk DECIMAL(5,2) NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    rating CHAR(1) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_evaluations_startup UNIQUE (startup_id),
    CONSTRAINT fk_evaluations_startup FOREIGN KEY (startup_id) REFERENCES startups (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_evaluations_range CHECK (
        financial BETWEEN 0 AND 100 AND market BETWEEN 0 AND 100 AND team BETWEEN 0 AND 100 AND
        innovation BETWEEN 0 AND 100 AND competitiveness BETWEEN 0 AND 100 AND
        scalability BETWEEN 0 AND 100 AND risk BETWEEN 0 AND 100 AND score BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Пользователи сайта.
-- password_hash — это результат password_hash(), а не сам пароль.
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    startup_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    text TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_startup FOREIGN KEY (startup_id) REFERENCES startups(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT uq_reviews_user_startup UNIQUE (user_id, startup_id),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
