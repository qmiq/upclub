<?php
$dateRaw = (string) ($meeting['starts_at'] ?? '');
$dateValue = $dateRaw === '' ? '' : (str_contains($dateRaw, 'T')
    ? substr($dateRaw, 0, 16)
    : date('Y-m-d\TH:i', strtotime($dateRaw)));
pageHeader($editing ? 'Редактировать встречу' : 'Создать встречу');
?>
<main class="form-page">
    <a class="back-link" href="index.php?page=manage">← Управление встречами</a>
    <h1><?= $editing ? 'Редактировать встречу' : 'Создать встречу' ?></h1>

    <form class="form-card meeting-form" method="post">
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="save_meeting">
        <input type="hidden" name="meeting_id" value="<?= $editing ? (int) $meeting['id'] : 0 ?>">

        <label>
            Название встречи
            <input type="text" name="title" maxlength="120" required value="<?= e($meeting['title'] ?? '') ?>">
        </label>
        <label>
            Игра
            <select name="game_id" required>
                <option value="">Выбери игру</option>
                <?php foreach ($games as $game): ?>
                    <option value="<?= (int) $game['id'] ?>" <?= (int) ($meeting['game_id'] ?? 0) === (int) $game['id'] ? 'selected' : '' ?>>
                        <?= e($game['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Дата и время
            <input type="datetime-local" name="starts_at" required value="<?= e($dateValue) ?>">
        </label>
        <label>
            Место
            <input type="text" name="location" maxlength="200" required value="<?= e($meeting['location'] ?? '') ?>">
        </label>
        <label>
            Лимит участников
            <input type="number" name="capacity" min="1" max="500" required value="<?= e($meeting['capacity'] ?? 8) ?>">
        </label>
        <label>
            Описание
            <textarea name="description" maxlength="4000" rows="5"><?= e($meeting['description'] ?? '') ?></textarea>
        </label>
        <label>
            Статус
            <select name="status">
                <option value="published" <?= ($meeting['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Опубликована</option>
                <option value="draft" <?= ($meeting['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Черновик</option>
            </select>
        </label>

        <div class="form-actions">
            <button class="button" type="submit">Сохранить</button>
            <a class="button button-light" href="index.php?page=manage">Отмена</a>
        </div>
    </form>
</main>
<?php pageFooter(); ?>
