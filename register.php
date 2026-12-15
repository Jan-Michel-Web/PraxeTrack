<?php
require_once __DIR__ . '/bootstrap.php';
if (current_user()) redirect('dashboard.php');

$error = '';
$values = ['jmeno' => '', 'prijmeni' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) $values[$key] = trim((string) ($_POST[$key] ?? ''));
    $password = (string) ($_POST['heslo'] ?? '');
    $password2 = (string) ($_POST['heslo2'] ?? '');
    $passwordErrors = password_policy_errors($password, $values['email']);

    if (in_array('', $values, true) || $password === '' || $password2 === '') {
        $error = 'Vyplňte prosím všechna pole.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Zadejte platnou e-mailovou adresu.';
    } elseif (strlen($values['jmeno']) > 320 || strlen($values['prijmeni']) > 320) {
        $error = 'Jméno nebo příjmení je příliš dlouhé.';
    } elseif ($password !== $password2) {
        $error = 'Zadaná hesla se neshodují.';
    } elseif ($passwordErrors) {
        $error = implode(' ', $passwordErrors);
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $spoj->prepare('INSERT INTO uzivatele (role, jmeno, prijmeni, email, heslo_hash) VALUES (\'zak\', ?, ?, ?, ?)');
            $stmt->bind_param('ssss', $values['jmeno'], $values['prijmeni'], $values['email'], $hash);
            $stmt->execute();
            $id = $spoj->insert_id;
            $stmt->close();
            session_regenerate_id(true);
            $_SESSION['uzivatel'] = ['id' => $id, 'jmeno' => $values['jmeno'], 'prijmeni' => $values['prijmeni'], 'role' => 'zak'];
            redirect('dashboard.php');
        } catch (mysqli_sql_exception $exception) {
            $error = $exception->getCode() === 1062
                ? 'Účet s touto e-mailovou adresou už existuje.'
                : 'Registraci se nepodařilo dokončit. Zkuste to prosím znovu.';
            error_log('Registration failed: ' . $exception->getMessage());
        }
    }
}
$pageTitle = 'Registrace';
require __DIR__ . '/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <div class="brand-mark large">P</div>
        <p class="eyebrow">ZAČNĚTE ORGANIZOVAT</p>
        <h1>Vytvoření účtu</h1>
        <p class="muted">Vytvořte si účet a začněte evidovat své odborné praxe.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?>
            <div class="form-grid two-columns">
                <label>Jméno<input type="text" name="jmeno" autocomplete="given-name" required maxlength="80" value="<?= h($values['jmeno']) ?>"></label>
                <label>Příjmení<input type="text" name="prijmeni" autocomplete="family-name" required maxlength="80" value="<?= h($values['prijmeni']) ?>"></label>
            </div>
            <label>E-mail<input type="email" name="email" autocomplete="email" required value="<?= h($values['email']) ?>"></label>
            <label>Heslo<input type="password" name="heslo" autocomplete="new-password" minlength="8" required><small>Min. 8 znaků, alespoň jedno malé a velké písmeno a číslo. Heslo nesmí obsahovat část e-mailu.</small></label>
            <label>Heslo znovu<input type="password" name="heslo2" autocomplete="new-password" minlength="8" required></label>
            <button class="button button-primary full-width" type="submit">Vytvořit účet</button>
        </form>
        <p class="auth-switch">Už máte účet? <a href="login.php">Přihlásit se</a></p>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
