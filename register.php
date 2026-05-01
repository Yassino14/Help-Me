<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

if (current_user()) {
    redirect_by_role(current_user());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Tous les champs sont obligatoires.';
    } else {
        $user = register_client($name, $email, $password);
        if ($user) {
            login_user($user);
            header('Location: client.php');
            exit;
        }
        $error = 'Cet email existe déjà.';
    }
}

$page_title = 'Inscription';
include __DIR__ . '/includes/header.php';
?>
<section class="section container narrow">
    <div class="auth-card reveal">
        <span class="eyebrow">Inscription client</span>
        <h1>Créer un compte</h1>
        <form method="post" class="auth-form">
            <label>Nom complet</label>
            <input class="input" type="text" name="name" required>
            <label>Email</label>
            <input class="input" type="email" name="email" required>
            <label>Mot de passe</label>
            <input class="input" type="password" name="password" required>
            <?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif; ?>
            <button class="btn btn-primary" type="submit">Créer le compte</button>
        </form>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
