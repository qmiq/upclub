<?php
pageHeader('Встречи клуба');
?>
<main>
    <section class="intro">
        <div class="intro-text">
            <p class="small-title">Клуб нард · Москва</p>
            <h1>Вечер за <span class="title-accent">нардами</span></h1>
            <p>Собираемся за доской, играем и знакомимся. Можно прийти со своим уровнем — правила подскажем.</p>
        </div>
        <img class="intro-photo" src="https://images.pexels.com/photos/16943668/pexels-photo-16943668.jpeg?cs=srgb&amp;w=1200" alt="Партия в нарды на деревянной доске">
    </section>

    <section class="content-section">
        <div class="section-title">
            <div>
                <p class="small-title">Расписание клуба</p>
                <h2>Встречи клуба</h2>
            </div>
            <?php if (isOrganizer()): ?>
                <a class="button" href="index.php?page=new">Создать встречу</a>
            <?php endif; ?>
        </div>

        <form class="search-form" method="get" role="search">
            <label class="visually-hidden" for="meeting-search">Поиск по названию встречи, игре или месту</label>
            <input id="meeting-search" type="search" name="q" placeholder="Название встречи или игры" value="<?= e($search) ?>">
            <button class="button button-light" type="submit">Найти</button>
        </form>

        <?php if (!$meetings): ?>
            <div class="empty-state">
                <h2><?= $search ? 'Ничего не нашлось' : 'Пока нет опубликованных встреч' ?></h2>
                <p><?= $search ? 'Измените запрос или вернитесь к полному расписанию.' : 'Новые встречи появятся здесь после публикации.' ?></p>
                <?php if ($search): ?><a href="index.php">Показать все встречи</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="meeting-grid">
                <?php foreach ($meetings as $meeting): ?>
                    <?php $freeSeats = max(0, (int) $meeting['capacity'] - (int) $meeting['occupied']); ?>
                    <article class="meeting-card">
                        <div class="card-heading">
                            <span class="game-label"><?= e($meeting['game_name']) ?></span>
                            <span class="seat-count"><?= (int) $meeting['occupied'] ?> / <?= (int) $meeting['capacity'] ?> мест</span>
                        </div>
                        <h3><?= e($meeting['title']) ?></h3>
                        <p class="meeting-date"><?= e(formatDate($meeting['starts_at'])) ?></p>
                        <p class="meeting-place"><?= e($meeting['location']) ?></p>
                        <div class="card-actions">
                            <a href="index.php?page=meeting&amp;id=<?= (int) $meeting['id'] ?>" aria-label="Подробнее о встрече: <?= e($meeting['title']) ?>">Подробнее</a>
                            <?php if ($freeSeats > 0): ?>
                                <?php if ($user && $user['role'] === 'participant'): ?>
                                    <form method="post" class="inline-form">
                                        <?php csrfField(); ?>
                                        <input type="hidden" name="action" value="join">
                                        <input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
                                        <button class="text-button join-link" type="submit" aria-label="Записаться на встречу: <?= e($meeting['title']) ?>">Записаться</button>
                                    </form>
                                <?php elseif (!$user): ?>
                                    <a class="join-link" href="index.php?page=login" aria-label="Войти и записаться на встречу: <?= e($meeting['title']) ?>">Записаться</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="muted">Мест нет</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if (!$user): ?>
        <aside class="signup-prompt">
            <div>
                <h2>Первый раз за доской?</h2>
                <p>Можно прийти одному. Правила объясним на месте.</p>
            </div>
            <a class="button" href="index.php?page=register">Создать аккаунт</a>
        </aside>
    <?php endif; ?>
</main>
<?php pageFooter(); ?>
