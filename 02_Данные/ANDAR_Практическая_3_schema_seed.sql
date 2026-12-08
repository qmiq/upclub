CREATE DATABASE andar_pr3_20261202
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE andar_pr3_20261202;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('participant', 'organizer') NOT NULL DEFAULT 'participant',
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE games (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_games_name (name)
) ENGINE=InnoDB;

CREATE TABLE meetings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  game_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  starts_at DATETIME NOT NULL,
  location VARCHAR(200) NOT NULL,
  capacity INT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  status ENUM('draft', 'published', 'cancelled', 'completed') NOT NULL DEFAULT 'published',
  PRIMARY KEY (id),
  KEY ix_meetings_game_id (game_id),
  KEY ix_meetings_status_starts_at (status, starts_at),
  CONSTRAINT chk_meetings_capacity_positive CHECK (capacity > 0),
  CONSTRAINT fk_meetings_game FOREIGN KEY (game_id)
    REFERENCES games (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE registrations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  PRIMARY KEY (id),
  UNIQUE KEY uq_registrations_meeting_user (meeting_id, user_id),
  KEY ix_registrations_meeting_status (meeting_id, status),
  KEY ix_registrations_user_id (user_id),
  CONSTRAINT fk_registrations_meeting FOREIGN KEY (meeting_id)
    REFERENCES meetings (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_registrations_user FOREIGN KEY (user_id)
    REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Учебные данные вымышлены. Хеши здесь являются заглушками и не используются для входа.
INSERT INTO users (id, username, name, password_hash, role) VALUES
  (1, 'demo_ivan', 'Иван Демин', 'fixture_hash_not_for_login_01', 'participant'),
  (2, 'demo_maria', 'Мария Орлова', 'fixture_hash_not_for_login_02', 'participant'),
  (3, 'demo_alex', 'Алексей Воронов', 'fixture_hash_not_for_login_03', 'participant'),
  (4, 'demo_nina', 'Нина Белова', 'fixture_hash_not_for_login_04', 'participant'),
  (5, 'demo_admin', 'Организатор клуба', 'fixture_hash_not_for_login_05', 'organizer');

INSERT INTO games (id, name, description) VALUES
  (1, 'Шахматы', 'Классическая игра для двух участников.'),
  (2, 'Шашки', 'Настольная логическая игра на клеточной доске.'),
  (3, 'Нарды', 'Игра с фишками и игральными костями.'),
  (4, 'Каркассон', 'Стратегическая игра с тайлами и развитием территории.'),
  (5, 'Колонизаторы', 'Экономическая стратегия с торговлей ресурсами.'),
  (6, 'Уно', 'Карточная игра для небольшой компании.'),
  (7, 'Мафия', 'Командная ролевая игра с обсуждением и голосованием.'),
  (8, 'Дженга', 'Игра на аккуратность и устойчивость башни.');

INSERT INTO meetings (id, game_id, title, starts_at, location, capacity, description, status) VALUES
  (1, 1, 'Вечер быстрых шахмат', '2026-12-10 18:00:00', 'Клуб, зал 1', 6, 'Учебная встреча по быстрым шахматам.', 'published'),
  (2, 4, 'Знакомство с Каркассоном', '2026-12-12 17:30:00', 'Клуб, зал 2', 4, 'Объяснение правил и пробная партия.', 'published'),
  (3, 3, 'Турнир по нардам', '2026-12-15 18:00:00', 'Клуб, зал 1', 2, 'Небольшой учебный турнир.', 'published'),
  (4, 5, 'Планирование встречи', '2026-12-18 17:00:00', 'Клуб, зал 3', 8, 'Черновик встречи для проверки статуса.', 'draft'),
  (5, 6, 'Карточный вечер', '2026-11-20 18:00:00', 'Клуб, зал 2', 5, 'Завершённая учебная встреча.', 'completed');

INSERT INTO registrations (id, meeting_id, user_id, created_at, status) VALUES
  (1, 1, 1, '2026-12-01 10:00:00', 'active'),
  (2, 1, 2, '2026-12-01 10:10:00', 'active'),
  (3, 1, 3, '2026-12-01 10:20:00', 'active'),
  (4, 2, 1, '2026-12-01 11:00:00', 'active'),
  (5, 2, 4, '2026-12-01 11:15:00', 'active'),
  (6, 3, 2, '2026-12-01 12:00:00', 'active'),
  (7, 3, 3, '2026-12-01 12:05:00', 'active'),
  (8, 5, 4, '2026-11-10 09:00:00', 'cancelled');