CREATE DATABASE IF NOT EXISTS andar_pr5_test_20261204
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE andar_pr5_test_20261204;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('participant', 'organizer') NOT NULL DEFAULT 'participant',
    PRIMARY KEY (id),
    UNIQUE KEY users_username_unique (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS games (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY games_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meetings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    starts_at DATETIME NOT NULL,
    location VARCHAR(200) NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    status ENUM('draft', 'published', 'cancelled', 'completed') NOT NULL DEFAULT 'published',
    PRIMARY KEY (id),
    KEY meetings_status_date (status, starts_at),
    CONSTRAINT meetings_game_fk
        FOREIGN KEY (game_id) REFERENCES games (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    meeting_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
    PRIMARY KEY (id),
    UNIQUE KEY registrations_meeting_user_unique (meeting_id, user_id),
    KEY registrations_meeting_status (meeting_id, status),
    CONSTRAINT registrations_meeting_fk
        FOREIGN KEY (meeting_id) REFERENCES meetings (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT registrations_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO games (name, description) VALUES
    ('Длинные нарды', 'Классический вариант игры в нарды.'),
    ('Короткие нарды', 'Короткая партия с борьбой за позицию.'),
    ('Нарды для новичков', 'Правила можно изучить за игровым столом.'),
    ('Гюльбара', 'Вариант нард с необычным началом партии.'),
    ('Турецкие нарды', 'Игра с собственным порядком ходов.'),
    ('Коса', 'Редкий вариант для знакомства.'),
    ('Дружеский турнир', 'Несколько партий без рейтинга.'),
    ('Открытый стол ANDAR', 'Свободная встреча участников клуба.');

