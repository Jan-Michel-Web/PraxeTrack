<?php
require_once __DIR__ . '/bootstrap.php';
if (current_user()) redirect('dashboard.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['heslo'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Zadejte platný e-mail a heslo.';
    } else {
        $stmt = $spoj->prepare('SELECT id_uzivatel, jmeno, prijmeni, role, heslo_hash FROM uzivatele WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($account && password_verify($password, $account['heslo_hash'])) {
            if (password_needs_rehash($account['heslo_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $update = $spoj->prepare('UPDATE uzivatele SET heslo_hash = ? WHERE id_uzivatel = ?');
                $update->bind_param('si', $newHash, $account['id_uzivatel']);
                $update->execute();
                $update->close();
            }
            session_regenerate_id(true);
            $_SESSION['uzivatel'] = [
                'id' => (int) $account['id_uzivatel'],
                'jmeno' => $account['jmeno'],
                'prijmeni' => $account['prijmeni'],
                'role' => $account['role'],
            ];
            redirect('dashboard.php');
        }
        $error = 'E-mail nebo heslo není správné.';
    }
}
$pageTitle = 'Přihlášení';
require __DIR__ . '/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <div class="brand-mark large">P</div>
        <p class="eyebrow">VÍTEJTE ZPĚT</p>
        <h1>Přihlášení</h1>
        <p class="muted">Přihlaste se a spravujte své odborné praxe na jednom místě.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?>
            <label>E-mail<input type="email" name="email" autocomplete="email" required value="<?= h($email) ?>" placeholder="vas@email.cz"></label>
            <label>Heslo<input type="password" name="heslo" autocomplete="current-password" required placeholder="Vaše heslo"></label>
            <button class="button button-primary full-width" type="submit">Přihlásit se</button>
        </form>
        <p class="auth-switch">Ještě nemáte účet? <a href="register.php">Vytvořit účet</a></p>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
