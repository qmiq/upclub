<?php
pageHeader($meeting['title']);
?>
<main class="detail-page">
    <a class="back-link" href="index.php">← Все встречи</a>
    <div class="detail-layout">
        <article class="detail-info">
            <p class="small-title"><?= e($meeting['game_name']) ?></p>
            <h1><?= e($meeting['title']) ?></h1>
            <span class="status-label <?= $meeting['status'] === 'cancelled' ? 'cancelled' : '' ?>">
                <?= e(match ($meeting['status']) {
                    'published' => 'Опубликована',
                    'draft' => 'Черновик',
                    'cancelled' => 'Отменена',
                    'completed' => 'Завершена',
                    default => 'Статус не указан',
                }) ?>
            </span>
            <p class="detail-description"><?= e($meeting['description']) ?></p>
            <dl class="meeting-facts">
                <div><dt>Игра</dt><dd><?= e($meeting['game_name']) ?></dd></div>
                <div><dt>Дата и время</dt><dd><?= e(formatDate($meeting['starts_at'])) ?></dd></div>
                <div><dt>Место</dt><dd><?= e($meeting['location']) ?></dd></div>
                <div><dt>Организатор</dt><dd>Клуб ANDAR</dd></div>
            </dl>
        </article>

        <aside class="booking-card" aria-labelledby="booking-title">
            <h2 id="booking-title">Запись на встречу</h2>
            <p><strong><?= (int) $meeting['free'] ?></strong> свободных мест из <?= (int) $meeting['capacity'] ?></p>

            <?php if (!$user): ?>
                <a class="button full-width" href="index.php?page=login">Войти, чтобы записаться</a>
            <?php elseif ($user['role'] === 'organizer'): ?>
                <p>Организатор не записывается как участник.</p>
            <?php elseif ($myRegistration === 'active'): ?>
                <form method="post">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="leave">
                    <input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
                    <button class="button button-light full-width" type="submit">Отменить запись</button>
                </form>
            <?php elseif ($meeting['free'] > 0 && strtotime($meeting['starts_at']) > time()): ?>
                <form method="post">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
                    <button class="button full-width" type="submit">Записаться</button>
                </form>
            <?php else: ?>
                <button class="button button-light full-width" type="button" disabled>Мест нет</button>
            <?php endif; ?>
        </aside>
    </div>
</main>
<?php pageFooter(); ?>
