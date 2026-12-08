<?php
pageHeader('Управление встречами');
?>
<main class="content-section">
    <div class="section-title">
        <div>
            <p class="small-title">Раздел организатора</p>
            <h1>Управление встречами</h1>
        </div>
        <a class="button" href="index.php?page=new">Создать встречу</a>
    </div>

    <?php if (!$meetings): ?>
        <div class="empty-state">
            <h2>Встреч пока нет</h2>
            <a class="button" href="index.php?page=new">Создать первую встречу</a>
        </div>
    <?php else: ?>
        <div class="list-stack">
            <?php foreach ($meetings as $meeting): ?>
                <article class="list-card">
                    <div class="list-card-info">
                        <span class="game-label"><?= e($meeting['game_name']) ?></span>
                        <h2><?= e($meeting['title']) ?></h2>
                        <p><?= e(formatDate($meeting['starts_at'])) ?> · <?= e($meeting['location']) ?></p>
                        <p>Участники: <?= (int) $meeting['occupied'] ?> из <?= (int) $meeting['capacity'] ?> · <?= e($meeting['status']) ?></p>
                    </div>
                    <div class="list-card-actions">
                        <a href="index.php?page=meeting&amp;id=<?= (int) $meeting['id'] ?>">Открыть</a>
                        <a href="index.php?page=edit&amp;id=<?= (int) $meeting['id'] ?>">Изменить</a>
                        <a href="index.php?page=participants&amp;id=<?= (int) $meeting['id'] ?>">Участники</a>
                        <a href="index.php?page=delete&amp;id=<?= (int) $meeting['id'] ?>">Удалить</a>
                        <?php if (in_array($meeting['status'], ['published', 'draft'], true)): ?>
                            <form method="post" class="inline-form">
                                <?php csrfField(); ?>
                                <input type="hidden" name="action" value="cancel_meeting">
                                <input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
                                <button class="text-button" type="submit">Отменить</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php pageFooter(); ?>
