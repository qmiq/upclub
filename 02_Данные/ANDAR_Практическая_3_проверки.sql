-- Проверки выполнять после загрузки schema_seed.sql в учебную базу.
USE andar_pr3_20261202;

-- Контроль количества записей: ожидаются users=5, games=8, meetings=5, registrations=8; всего 26.
SELECT 'users' AS table_name, COUNT(*) AS rows_count FROM users
UNION ALL SELECT 'games', COUNT(*) FROM games
UNION ALL SELECT 'meetings', COUNT(*) FROM meetings
UNION ALL SELECT 'registrations', COUNT(*) FROM registrations;

-- Контроль связей: запрос должен вернуть 0.
SELECT COUNT(*) AS orphan_meetings
FROM meetings m LEFT JOIN games g ON g.id = m.game_id WHERE g.id IS NULL;
SELECT COUNT(*) AS orphan_registrations
FROM registrations r
LEFT JOIN meetings m ON m.id = r.meeting_id
LEFT JOIN users u ON u.id = r.user_id
WHERE m.id IS NULL OR u.id IS NULL;

-- Проверка занятости опубликованных встреч.
SELECT m.id, m.title, m.capacity,
       SUM(CASE WHEN r.status = 'active' THEN 1 ELSE 0 END) AS active_places
FROM meetings m
LEFT JOIN registrations r ON r.meeting_id = m.id
WHERE m.status = 'published'
GROUP BY m.id, m.title, m.capacity
ORDER BY m.id;