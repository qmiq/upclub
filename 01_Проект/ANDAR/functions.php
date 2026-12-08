<?php

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isOrganizer(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'organizer';
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function setMessage(string $message, string $type = 'success'): void
{
    $_SESSION['message'] = [
        'text' => $message,
        'type' => $type,
    ];
}

function csrfField(): void
{
    echo '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">';
}

function rememberMeetingFormValues(array $post): int
{
    $meetingId = filter_var($post['meeting_id'] ?? 0, FILTER_VALIDATE_INT);
    $meetingId = $meetingId === false ? 0 : max(0, $meetingId);
    $value = static fn (string $key): string => isset($post[$key]) && is_scalar($post[$key])
        ? trim((string) $post[$key])
        : '';

    $_SESSION['meeting_form_id'] = $meetingId;
    $_SESSION['meeting_form_values'] = [
        'title' => $value('title'),
        'game_id' => $value('game_id'),
        'starts_at' => $value('starts_at'),
        'location' => $value('location'),
        'capacity' => $value('capacity'),
        'description' => $value('description'),
        'status' => $value('status'),
    ];

    return $meetingId;
}

function formatDate(string $date): string
{
    return date('d.m.Y · H:i', strtotime($date));
}

function activeRegistrationCount(PDO $pdo, int $meetingId): int
{
    $query = $pdo->prepare(
        "SELECT COUNT(*) FROM registrations WHERE meeting_id = ? AND status = 'active'"
    );
    $query->execute([$meetingId]);

    return (int) $query->fetchColumn();
}

function findMeeting(PDO $pdo, int $meetingId): ?array
{
    $query = $pdo->prepare(
        "SELECT meetings.*, games.name AS game_name,
                (SELECT COUNT(*) FROM registrations
                 WHERE registrations.meeting_id = meetings.id
                 AND registrations.status = 'active') AS occupied
         FROM meetings
         JOIN games ON games.id = meetings.game_id
         WHERE meetings.id = ?"
    );
    $query->execute([$meetingId]);
    $meeting = $query->fetch();

    if (!$meeting) {
        return null;
    }

    $meeting['free'] = max(0, (int) $meeting['capacity'] - (int) $meeting['occupied']);

    return $meeting;
}

function pageHeader(string $title): void
{
    $user = currentUser();
    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);
    ?>
    <!doctype html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> — ANDAR</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
    <div class="site-wrap">
        <header class="site-header">
            <a class="logo" href="index.php">ANDAR</a>
            <nav class="main-nav" aria-label="Основная навигация">
                <a href="index.php">Встречи</a>
                <?php if ($user): ?>
                    <a href="index.php?page=mine">Мои записи</a>
                <?php endif; ?>
                <?php if (isOrganizer()): ?>
                    <a href="index.php?page=manage">Управление встречами</a>
                <?php endif; ?>
            </nav>
            <div class="user-menu">
                <?php if ($user): ?>
                    <span><?= e($user['name']) ?></span>
                    <form method="post" class="inline-form">
                        <?php csrfField(); ?>
                        <input type="hidden" name="action" value="logout">
                        <button class="text-button" type="submit">Выйти</button>
                    </form>
                <?php else: ?>
                    <a href="index.php?page=login">Войти</a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($message): ?>
            <div class="notice <?= e($message['type']) ?>" role="<?= $message['type'] === 'error' ? 'alert' : 'status' ?>" aria-live="polite">
                <?= e($message['text']) ?>
            </div>
        <?php endif; ?>
<?php
}

function pageFooter(): void
{
    ?>
        <footer class="site-footer">
            <span>ANDAR · клуб нард в Москве</span>
            <span>Учебный проект</span>
        </footer>
    </div>
    </body>
    </html>
<?php
}

function renderServiceUnavailable(): void
{
    http_response_code(503);
    require __DIR__ . '/pages/service-error.php';
    exit;
}
