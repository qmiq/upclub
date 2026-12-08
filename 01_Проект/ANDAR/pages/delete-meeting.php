<?php pageHeader('Подтверждение удаления'); ?>
<main class="form-page">
    <a class="back-link" href="index.php?page=manage">← Управление встречами</a>
    <section class="form-card delete-confirmation" aria-labelledby="delete-title">
        <h1 id="delete-title">Удалить встречу?</h1>
        <p>Будет удалена встреча «<?= e($meeting['title']) ?>».</p>
        <?php if ($registrationCount > 0): ?>
            <div class="notice error" role="alert">
                У встречи есть связанные записи участников: <?= $registrationCount ?>. Удаление невозможно, чтобы сохранить связи и историю.
            </div>
            <a class="button button-light" href="index.php?page=manage">Вернуться к списку</a>
        <?php else: ?>
            <p>У встречи нет связанных записей участников. Это действие нельзя отменить.</p>
            <form method="post" class="form-actions">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="delete_meeting">
                <input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
                <button class="button button-danger" type="submit">Да, удалить встречу</button>
                <a class="button button-light" href="index.php?page=manage">Отмена</a>
            </form>
        <?php endif; ?>
    </section>
</main>
<?php pageFooter(); ?>
