<?php
pageHeader('Мои записи');
?>
<main class="content-section">
    <div class="section-title">
        <div>
            <p class="small-title">Личный список</p>
            <h1>Мои записи</h1>
        </div>
    </div>

    <?php if (!$meetings): ?>
        <div class="empty-state">
            <h2>Ты пока ни на что не записан</h2>
            <a class="button" href="index.php">Посмотреть встречи</a>
        </div>
    <?php else: ?>
        <div class="list-stack">
            <?php foreach ($meetings as $meeting): ?>
                <article class="list-card">
                    <div class="list-card-info">
                        <span class="game-label"><?= e($meeting['game_name']) ?></span>
                        <h2><?= e($meeting['title']) ?></h2>
                        <p><?= e(formatDate($meeting['starts_at'])) ?> · <?= e($meeting['location']) ?></p>
                    </div>
                    <div class="list-card-actions">
                        <span class="status-label <?= $meeting['registration_status'] === 'cancelled' ? 'cancelled' : '' ?>">
                            <?= $meeting['registration_status'] === 'active' ? 'Записан' : 'Отменена' ?>
                        </span>
                        <a href="index.php?page=meeting&amp;id=<?= (int) $meeting['id'] ?>">Открыть</a>
                        <?php if ($meeting['registration_status'] === 'active'): ?>
                            <form method="post" class="inline-form">
                                <?php csrfField(); ?>
                                <input type="hidden" name="action" value="leave">
                                <input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
                                <input type="hidden" name="return_to" value="mine">
                                <button class="text-button" type="submit">Отменить запись</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php pageFooter(); ?>
