<?php

session_start();
date_default_timezone_set('Europe/Moscow');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

try {
    $pdo = connectToDatabase();
} catch (PDOException $exception) {
    error_log('ANDAR database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    require __DIR__ . '/pages/service-error.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['token'] ?? '');

    if (!hash_equals($_SESSION['token'], $token)) {
        setMessage('Форма устарела. Обнови страницу и попробуй ещё раз.', 'error');
        redirect('index.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'signup') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $passwordAgain = (string) ($_POST['password_again'] ?? '');

            if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
                throw new DomainException('Имя должно быть длиной от 2 до 120 символов.');
            }
            if (!preg_match('/^[a-zA-Z0-9._-]{3,30}$/', $username)) {
                throw new DomainException('Логин: от 3 до 30 латинских букв, цифр, точек или дефисов.');
            }
            if (strlen($password) < 8) {
                throw new DomainException('Пароль должен содержать не меньше 8 символов.');
            }
            if ($password !== $passwordAgain) {
                throw new DomainException('Пароли не совпадают.');
            }

            $checkUser = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $checkUser->execute([$username]);
            if ($checkUser->fetch()) {
                throw new DomainException('Такой логин уже занят.');
            }

            $addUser = $pdo->prepare(
                "INSERT INTO users (username, name, password_hash, role)
                 VALUES (?, ?, ?, 'participant')"
            );
            $addUser->execute([$username, $name, password_hash($password, PASSWORD_DEFAULT)]);

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $pdo->lastInsertId(),
                'username' => $username,
                'name' => $name,
                'role' => 'participant',
            ];
            setMessage('Аккаунт создан. Добро пожаловать в ANDAR!');
            redirect('index.php');
        }

        if ($action === 'login') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $query = $pdo->prepare(
                'SELECT id, username, name, password_hash, role FROM users WHERE username = ?'
            );
            $query->execute([$username]);
            $user = $query->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                throw new DomainException('Логин или пароль не подошёл.');
            }

            unset($user['password_hash']);
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            setMessage('С возвращением, ' . $user['name'] . '!');
            redirect($user['role'] === 'organizer' ? 'index.php?page=manage' : 'index.php');
        }

        if ($action === 'logout') {
            unset($_SESSION['user']);
            session_regenerate_id(true);
            setMessage('Ты вышел из клуба.');
            redirect('index.php');
        }

        $user = currentUser();
        if (!$user) {
            throw new DomainException('Сначала войди в клуб.');
        }

        if ($action === 'join' || $action === 'leave') {
            if ($user['role'] !== 'participant') {
                throw new DomainException('Записаться на встречу может участник клуба.');
            }

            $meetingId = (int) ($_POST['meeting_id'] ?? 0);
            $pdo->beginTransaction();

            $meetingQuery = $pdo->prepare(
                'SELECT id, status, starts_at, capacity FROM meetings WHERE id = ? FOR UPDATE'
            );
            $meetingQuery->execute([$meetingId]);
            $meeting = $meetingQuery->fetch();
            if (!$meeting) {
                throw new DomainException('Встреча не найдена.');
            }

            $registrationQuery = $pdo->prepare(
                'SELECT id, status FROM registrations WHERE meeting_id = ? AND user_id = ? FOR UPDATE'
            );
            $registrationQuery->execute([$meetingId, $user['id']]);
            $registration = $registrationQuery->fetch();

            if ($action === 'join') {
                if ($meeting['status'] !== 'published' || strtotime($meeting['starts_at']) <= time()) {
                    throw new DomainException('Запись на эту встречу закрыта.');
                }
                if ($registration && $registration['status'] === 'active') {
                    throw new DomainException('Ты уже записан на эту встречу.');
                }
                if (activeRegistrationCount($pdo, $meetingId) >= (int) $meeting['capacity']) {
                    throw new DomainException('Свободных мест больше нет.');
                }

                if ($registration) {
                    $query = $pdo->prepare(
                        "UPDATE registrations SET status = 'active', created_at = NOW() WHERE id = ?"
                    );
                    $query->execute([$registration['id']]);
                } else {
                    $query = $pdo->prepare(
                        "INSERT INTO registrations (meeting_id, user_id, status) VALUES (?, ?, 'active')"
                    );
                    $query->execute([$meetingId, $user['id']]);
                }
                $message = 'Готово, ты записан на встречу.';
            } else {
                if (!$registration || $registration['status'] !== 'active') {
                    throw new DomainException('Активная запись не найдена.');
                }

                $query = $pdo->prepare(
                    "UPDATE registrations SET status = 'cancelled' WHERE id = ?"
                );
                $query->execute([$registration['id']]);
                $message = 'Запись отменена. Место снова доступно.';
            }

            $pdo->commit();
            setMessage($message);
            if (($_POST['return_to'] ?? '') === 'mine') {
                redirect('index.php?page=mine');
            }
            redirect('index.php?page=meeting&id=' . $meetingId);
        }

        if ($action === 'save_meeting') {
            if (!isOrganizer()) {
                throw new DomainException('Это действие доступно организатору.');
            }

            $meetingId = filter_var($_POST['meeting_id'] ?? 0, FILTER_VALIDATE_INT);
            $title = isset($_POST['title']) && is_scalar($_POST['title']) ? trim((string) $_POST['title']) : '';
            $gameId = filter_var($_POST['game_id'] ?? 0, FILTER_VALIDATE_INT);
            $startsAt = isset($_POST['starts_at']) && is_scalar($_POST['starts_at']) ? trim((string) $_POST['starts_at']) : '';
            $location = isset($_POST['location']) && is_scalar($_POST['location']) ? trim((string) $_POST['location']) : '';
            $capacityInput = isset($_POST['capacity']) && is_scalar($_POST['capacity']) ? trim((string) $_POST['capacity']) : '';
            $capacity = filter_var($capacityInput, FILTER_VALIDATE_INT);
            $description = isset($_POST['description']) && is_scalar($_POST['description']) ? trim((string) $_POST['description']) : '';
            $status = isset($_POST['status']) && is_scalar($_POST['status']) ? (string) $_POST['status'] : '';

            if ($meetingId === false || $meetingId < 0) {
                throw new DomainException('Не удалось определить встречу для сохранения.');
            }
            if ($gameId === false || $gameId < 1) {
                throw new DomainException('Выбери игру из списка.');
            }

            if ($title === '' || mb_strlen($title) > 120) {
                throw new DomainException('Укажи название встречи (до 120 символов).');
            }
            if ($location === '' || mb_strlen($location) > 200) {
                throw new DomainException('Укажи место встречи (до 200 символов).');
            }
            if ($capacity === false || $capacity < 1 || $capacity > 500) {
                throw new DomainException('Лимит должен быть от 1 до 500 участников.');
            }
            $meetingDate = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $startsAt);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$meetingDate || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $meetingDate->format('Y-m-d\\TH:i') !== $startsAt || $meetingDate->getTimestamp() <= time()) {
                throw new DomainException('Укажи дату и время в будущем.');
            }
            if (mb_strlen($description) > 4000) {
                throw new DomainException('Описание должно быть короче 4000 символов.');
            }
            if (!in_array($status, ['published', 'draft'], true)) {
                throw new DomainException('Выбери статус публикации.');
            }

            $gameQuery = $pdo->prepare('SELECT id FROM games WHERE id = ?');
            $gameQuery->execute([$gameId]);
            if (!$gameQuery->fetch()) {
                throw new DomainException('Выбери игру из списка.');
            }

            $dateForDatabase = $meetingDate->format('Y-m-d H:i:s');
            if ($meetingId > 0) {
                $existingMeeting = $pdo->prepare('SELECT id FROM meetings WHERE id = ?');
                $existingMeeting->execute([$meetingId]);
                if (!$existingMeeting->fetchColumn()) {
                    throw new DomainException('Встреча для изменения не найдена.');
                }

                $registered = activeRegistrationCount($pdo, $meetingId);
                if ($capacity < $registered) {
                    throw new DomainException('Нельзя уменьшить лимит: уже записаны ' . $registered . ' человек.');
                }

                $query = $pdo->prepare(
                    'UPDATE meetings
                     SET game_id = ?, title = ?, starts_at = ?, location = ?,
                         capacity = ?, description = ?, status = ?
                     WHERE id = ?'
                );
                $query->execute([
                    $gameId, $title, $dateForDatabase, $location,
                    $capacity, $description, $status, $meetingId,
                ]);
                setMessage('Изменения сохранены.');
            } else {
                $query = $pdo->prepare(
                    'INSERT INTO meetings
                        (game_id, title, starts_at, location, capacity, description, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $query->execute([
                    $gameId, $title, $dateForDatabase, $location,
                    $capacity, $description, $status,
                ]);
                setMessage('Встреча создана.');
            }

            redirect('index.php?page=manage');
        }

        if ($action === 'cancel_meeting') {
            if (!isOrganizer()) {
                throw new DomainException('Это действие доступно организатору.');
            }

            $query = $pdo->prepare(
                "UPDATE meetings SET status = 'cancelled'
                 WHERE id = ? AND status IN ('published', 'draft')"
            );
            $query->execute([(int) ($_POST['meeting_id'] ?? 0)]);
            if ($query->rowCount() === 0) {
                throw new DomainException('Встреча не найдена или уже отменена.');
            }

            setMessage('Встреча отменена.');
            redirect('index.php?page=manage');
        }

        if ($action === 'delete_meeting') {
            if (!isOrganizer()) {
                throw new DomainException('Это действие доступно организатору.');
            }

            $meetingId = filter_var($_POST['meeting_id'] ?? 0, FILTER_VALIDATE_INT);
            if ($meetingId === false || $meetingId < 1) {
                throw new DomainException('Не удалось определить встречу для удаления.');
            }

            $meetingQuery = $pdo->prepare('SELECT id FROM meetings WHERE id = ?');
            $meetingQuery->execute([$meetingId]);
            if (!$meetingQuery->fetchColumn()) {
                throw new DomainException('Встреча не найдена.');
            }

            $registrationQuery = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE meeting_id = ?');
            $registrationQuery->execute([$meetingId]);
            if ((int) $registrationQuery->fetchColumn() > 0) {
                throw new DomainException('Нельзя удалить встречу, пока с ней связаны записи участников. Отмени встречу или сначала обработай записи.');
            }

            try {
                $deleteQuery = $pdo->prepare('DELETE FROM meetings WHERE id = ?');
                $deleteQuery->execute([$meetingId]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new DomainException('Нельзя удалить встречу, пока с ней связаны записи участников.');
                }
                throw $exception;
            }

            setMessage('Встреча удалена.');
            redirect('index.php?page=manage');
        }

        throw new DomainException('Не удалось выполнить это действие.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        setMessage($exception->getMessage(), 'error');
        if ($action === 'save_meeting') {
            $meetingId = rememberMeetingFormValues($_POST);
            redirect($meetingId > 0
                ? 'index.php?page=edit&id=' . $meetingId
                : 'index.php?page=new');
        }
        $returnPage = (string) ($_POST['return_to'] ?? '');
        if ($action === 'signup') {
            redirect('index.php?page=register');
        }
        if ($action === 'login') {
            redirect('index.php?page=login');
        }
        if ($returnPage === 'mine') {
            redirect('index.php?page=mine');
        }
        if (!empty($_POST['meeting_id'])) {
            redirect('index.php?page=meeting&id=' . (int) $_POST['meeting_id']);
        }
        redirect('index.php');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        setMessage('Не получилось сохранить данные. Попробуй ещё раз.', 'error');
        if ($action === 'save_meeting') {
            $meetingId = rememberMeetingFormValues($_POST);
            redirect($meetingId > 0
                ? 'index.php?page=edit&id=' . $meetingId
                : 'index.php?page=new');
        }
        redirect('index.php');
    }
}

$page = (string) ($_GET['page'] ?? 'meetings');
$user = currentUser();

if (in_array($page, ['login', 'register'], true)) {
    require __DIR__ . '/pages/auth.php';
    exit;
}

if ($page === 'meeting') {
    try {
        $meeting = findMeeting($pdo, (int) ($_GET['id'] ?? 0));
        $hasRegistration = false;
        if ($meeting && $user && !isOrganizer()) {
            $checkRegistration = $pdo->prepare(
                'SELECT id FROM registrations WHERE meeting_id = ? AND user_id = ?'
            );
            $checkRegistration->execute([$meeting['id'], $user['id']]);
            $hasRegistration = (bool) $checkRegistration->fetchColumn();
        }
    } catch (Throwable $exception) {
        error_log('ANDAR meeting read failed: ' . $exception->getMessage());
        renderServiceUnavailable();
    }
    if (!$meeting || ($meeting['status'] !== 'published' && !isOrganizer() && !$hasRegistration)) {
        http_response_code(404);
        require __DIR__ . '/pages/not-found.php';
        exit;
    }

    $myRegistration = null;
    if ($user) {
        $query = $pdo->prepare(
            'SELECT status FROM registrations WHERE meeting_id = ? AND user_id = ?'
        );
        $query->execute([$meeting['id'], $user['id']]);
        $myRegistration = $query->fetchColumn() ?: null;
    }

    require __DIR__ . '/pages/meeting.php';
    exit;
}

if ($page === 'mine') {
    if (!$user) {
        setMessage('Войди, чтобы увидеть свои записи.', 'error');
        redirect('index.php?page=login');
    }

    $query = $pdo->prepare(
        'SELECT registrations.status AS registration_status, meetings.*, games.name AS game_name
         FROM registrations
         JOIN meetings ON meetings.id = registrations.meeting_id
         JOIN games ON games.id = meetings.game_id
         WHERE registrations.user_id = ?
         ORDER BY meetings.starts_at DESC'
    );
    $query->execute([$user['id']]);
    $meetings = $query->fetchAll();
    require __DIR__ . '/pages/mine.php';
    exit;
}

if (in_array($page, ['manage', 'new', 'edit', 'participants', 'delete'], true) && !isOrganizer()) {
    http_response_code(403);
    require __DIR__ . '/pages/no-access.php';
    exit;
}

if ($page === 'manage') {
    $meetings = $pdo->query(
        'SELECT meetings.*, games.name AS game_name,
                (SELECT COUNT(*) FROM registrations
                 WHERE registrations.meeting_id = meetings.id
                 AND registrations.status = \'active\') AS occupied
         FROM meetings
         JOIN games ON games.id = meetings.game_id
         ORDER BY meetings.starts_at DESC'
    )->fetchAll();
    require __DIR__ . '/pages/manage.php';
    exit;
}

if ($page === 'new' || $page === 'edit') {
    $meetingId = (int) ($_GET['id'] ?? 0);
    $meeting = $meetingId ? findMeeting($pdo, $meetingId) : null;
    $games = $pdo->query('SELECT id, name FROM games ORDER BY id')->fetchAll();

    if ($meetingId && !$meeting) {
        http_response_code(404);
        require __DIR__ . '/pages/not-found.php';
        exit;
    }

    $formValues = $_SESSION['meeting_form_values'] ?? null;
    $formMeetingId = (int) ($_SESSION['meeting_form_id'] ?? -1);
    unset($_SESSION['meeting_form_values'], $_SESSION['meeting_form_id']);
    if (is_array($formValues) && $formMeetingId === $meetingId) {
        $meeting = array_merge($meeting ?? [], $formValues);
    }
    $editing = $meetingId > 0;

    require __DIR__ . '/pages/meeting-form.php';
    exit;
}

if ($page === 'delete') {
    $meeting = findMeeting($pdo, (int) ($_GET['id'] ?? 0));
    if (!$meeting) {
        http_response_code(404);
        require __DIR__ . '/pages/not-found.php';
        exit;
    }

    $registrationQuery = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE meeting_id = ?');
    $registrationQuery->execute([$meeting['id']]);
    $registrationCount = (int) $registrationQuery->fetchColumn();
    require __DIR__ . '/pages/delete-meeting.php';
    exit;
}

if ($page === 'participants') {
    $meeting = findMeeting($pdo, (int) ($_GET['id'] ?? 0));
    if (!$meeting) {
        http_response_code(404);
        require __DIR__ . '/pages/not-found.php';
        exit;
    }

    $query = $pdo->prepare(
        'SELECT users.name, registrations.created_at, registrations.status
         FROM registrations
         JOIN users ON users.id = registrations.user_id
         WHERE registrations.meeting_id = ?
         ORDER BY registrations.created_at'
    );
    $query->execute([$meeting['id']]);
    $participants = $query->fetchAll();
    require __DIR__ . '/pages/participants.php';
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
try {
    $query = $pdo->prepare(
        "SELECT meetings.*, games.name AS game_name,
                (SELECT COUNT(*) FROM registrations
                 WHERE registrations.meeting_id = meetings.id
                 AND registrations.status = 'active') AS occupied
         FROM meetings
         JOIN games ON games.id = meetings.game_id
         WHERE meetings.status = 'published'
           AND meetings.starts_at > NOW()
           AND (? = '' OR meetings.title LIKE ? OR games.name LIKE ? OR meetings.location LIKE ?)
         ORDER BY meetings.starts_at"
    );
    $like = '%' . $search . '%';
    $query->execute([$search, $like, $like, $like]);
    $meetings = $query->fetchAll();
} catch (Throwable $exception) {
    error_log('ANDAR meeting list read failed: ' . $exception->getMessage());
    renderServiceUnavailable();
}
require __DIR__ . '/pages/home.php';
