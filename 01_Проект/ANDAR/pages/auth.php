<?php
$registering = $page === 'register';
pageHeader($registering ? 'Регистрация' : 'Вход');
?>
<main class="auth-page">
    <div class="auth-heading">
        <p class="small-title">ANDAR · Москва</p>
        <h1><?= $registering ? 'Присоединяйся к клубу' : 'Рады снова видеть' ?></h1>
        <p>Найди компанию для партии и приходи за стол.</p>
    </div>

    <form class="form-card" method="post">
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?= $registering ? 'signup' : 'login' ?>">
        <h2><?= $registering ? 'Регистрация' : 'Войти в клуб' ?></h2>

        <?php if ($registering): ?>
            <label>
                Имя
                <input type="text" name="name" maxlength="120" required autocomplete="name">
            </label>
        <?php endif; ?>

        <label>
            Логин
            <input type="text" name="username" minlength="3" maxlength="30" required autocomplete="username">
        </label>
        <label>
            Пароль
            <input type="password" name="password" minlength="8" required autocomplete="<?= $registering ? 'new-password' : 'current-password' ?>">
        </label>

        <?php if ($registering): ?>
            <label>
                Повтори пароль
                <input type="password" name="password_again" minlength="8" required autocomplete="new-password">
            </label>
        <?php endif; ?>

        <button class="button form-submit" type="submit">
            <?= $registering ? 'Создать аккаунт' : 'Войти' ?>
        </button>
        <p class="form-switch">
            <?php if ($registering): ?>
                Уже есть аккаунт? <a href="index.php?page=login">Войти</a>
            <?php else: ?>
                Ещё не зарегистрирован? <a href="index.php?page=register">Создать аккаунт</a>
            <?php endif; ?>
        </p>
    </form>
</main>
<?php pageFooter(); ?>
