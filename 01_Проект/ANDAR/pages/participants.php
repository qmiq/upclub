<?php
pageHeader('Участники встречи');
?>
<main class="content-section">
    <a class="back-link" href="index.php?page=meeting&amp;id=<?= (int) $meeting['id'] ?>">← Вернуться к встрече</a>
    <div class="section-title">
        <div>
            <p class="small-title"><?= e($meeting['title']) ?></p>
            <h1>Участники встречи</h1>
        </div>
        <p><?= (int) $meeting['occupied'] ?> из <?= (int) $meeting['capacity'] ?> записались</p>
    </div>

    <?php if (!$participants): ?>
        <div class="empty-state">
            <h2>На встречу ещё никто не записался</h2>
        </div>
    <?php else: ?>
        <div class="list-stack">
            <?php foreach ($participants as $participant): ?>
                <article class="list-card">
                    <div class="list-card-info">
                        <h2><?= e($participant['name']) ?></h2>
                        <p>Дата записи: <?= e(formatDate($participant['created_at'])) ?></p>
                    </div>
                    <span class="status-label <?= $participant['status'] === 'cancelled' ? 'cancelled' : '' ?>">
                        <?= $participant['status'] === 'active' ? 'Участвует' : 'Отменена' ?>
                    </span>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php pageFooter(); ?>
