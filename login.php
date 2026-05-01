<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

if (current_user()) {
    redirect_by_role(current_user());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $user = authenticate_user($email, $password);

    if ($user) {
        login_user($user);
        redirect_by_role($user);
    }

    $error = 'Email ou mot de passe incorrect.';
}

$page_title = 'Connexion';
include __DIR__ . '/includes/header.php';
?>
<section class="section container narrow">
    <div class="auth-card reveal">
        <span class="eyebrow">Connexion</span>
        <h1>Accéder à votre espace</h1>
        <form method="post" class="auth-form">
            <label>Email</label>
            <input class="input" type="email" name="email" required>
            <label>Mot de passe</label>
            <input class="input" type="password" name="password" required>
            <?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif; ?>
            <button class="btn btn-primary" type="submit">Se connecter</button>
        </form>
        <p class="hint">Comptes démo: admin@helpme.local / admin123, employee@helpme.local / emp123, client@helpme.local / client123</p>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
