<?php
/**
 * Autor: Raul Rubio - Pt04
 * login.php
 * Formulario de inicio de sesión (la lógica está en controlador/auth.php).
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/controlador/auth.php';

exigirAnonimo();
$estado  = procesarLogin();
$errores = $estado['errores'];
$recordar = $estado['recordar'];
$captcha  = $estado['captcha'];

$title = 'Login · Umamusume: Pretty Derby';
include __DIR__ . '/includes/head.php';

$inputClass = 'w-full rounded-full border border-black bg-white px-5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-pink';
?>

<main id="main" tabindex="-1" class="grid flex-1 lg:grid-cols-[35%_1fr]">
    <section class="flex flex-col items-center px-8 py-10">
        <a href="index.php" aria-label="Home"><?php $logoClass = 'h-20'; include __DIR__ . '/includes/logo.php'; ?></a>

        <h1 class="mt-14 text-xl font-bold">Welcome back trainer!</h1>

        <form action="login.php" method="post" class="mt-8 w-full max-w-[250px] space-y-4" novalidate>
            <?= campoCsrf() ?>

            <?php if (!empty($errores['general'])): ?>
                <p class="rounded-2xl border border-red-600 bg-red-100 px-4 py-2 text-xs font-bold text-red-800" role="alert"><?= e($errores['general']) ?></p>
            <?php endif; ?>

            <div>
                <label for="identifier" class="sr-only">Username or email</label>
                <input id="identifier" name="identifier" type="text" placeholder="Username or email"
                       value="<?= e($estado['identificador']) ?>" autocomplete="username" class="<?= $inputClass ?>">
                <?= errorCampo($errores, 'identifier') ?>
            </div>
            <div>
                <label for="password" class="sr-only">Password</label>
                <input id="password" name="password" type="password" placeholder="Password"
                       autocomplete="current-password" class="<?= $inputClass ?>">
                <?= errorCampo($errores, 'password') ?>
            </div>
            <!-- Remember me (Pt05): solo para este login, no para Google (justificado en el README) -->
            <div class="flex items-center gap-2">
                <input id="remember" name="remember" type="checkbox" value="1"
                       class="h-4 w-4 accent-brand-pink"<?= $recordar ? ' checked' : '' ?>>
                <label for="remember" class="text-xs font-bold">Remember me (30 days)</label>
            </div>
            <?php if ($captcha && recaptchaConfigurado()): ?>
                <!-- Tras 3 intentos fallidos: reCAPTCHA v2. El servidor lo vuelve a comprobar con Google -->
                <div>
                    <p class="mb-2 text-xs font-bold">Too many failed attempts. Please confirm you are not a robot.</p>
                    <div class="g-recaptcha" data-sitekey="<?= e(recaptchaSiteKey()) ?>" data-size="compact"></div>
                </div>
                <script src="https://www.google.com/recaptcha/api.js?hl=en" async defer></script>
            <?php endif; ?>
            <?php include __DIR__ . '/includes/social.php'; ?>

            <div class="flex items-center justify-between pt-1">
                <button type="submit" class="rounded-full bg-brand-pink px-6 py-2 text-sm font-bold text-white hover:brightness-110">Login</button>
                <a href="register.php" class="text-xs font-bold text-brand-pink hover:underline">Register</a>
            </div>
        </form>
    </section>

    <?php include __DIR__ . '/includes/auth_hero.php'; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
