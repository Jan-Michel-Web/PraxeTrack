<?php
require_once __DIR__ . '/bootstrap.php';
$user = require_login();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old = (string) ($_POST['stare_heslo'] ?? '');
    $new = (string) ($_POST['nove_heslo'] ?? '');
    $repeat = (string) ($_POST['nove_heslo2'] ?? '');
    if ($old === '' || $new === '' || $repeat === '') {
        $error = 'Vyplňte všechna pole.';
    } elseif ($new !== $repeat) {
        $error = 'Nová hesla se neshodují.';
    } elseif ($old === $new) {
        $error = 'Nové heslo musí být jiné než současné.';
    } else {
        $stmt = $spoj->prepare('SELECT email, heslo_hash FROM uzivatele WHERE id_uzivatel = ?');
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row || !password_verify($old, $row['heslo_hash'])) {
            $error = 'Současné heslo není správné.';
        } else {
            $passwordErrors = password_policy_errors($new, $row['email']);
            if ($passwordErrors) {
                $error = implode(' ', $passwordErrors);
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $spoj->prepare('UPDATE uzivatele SET heslo_hash = ? WHERE id_uzivatel = ?');
                $stmt->bind_param('si', $hash, $user['id']);
                $stmt->execute();
                $stmt->close();
                flash('success', 'Heslo bylo úspěšně změněno.');
                redirect('dashboard.php');
            }
        }
    }
}
$pageTitle = 'Změna hesla';
require __DIR__ . '/header.php';
?>
<section class="content-card narrow-card">
    <div class="section-heading"><div><p class="eyebrow">ZABEZPEČENÍ ÚČTU</p><h1>Změna hesla</h1></div><a class="button button-ghost" href="dashboard.php">← Zpět</a></div>
    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Současné heslo<input type="password" name="stare_heslo" autocomplete="current-password" required></label>
        <label>Nové heslo<input type="password" name="nove_heslo" autocomplete="new-password" minlength="8" required><small>Min. 8 znaků, alespoň jedno malé a velké písmeno a číslo. Heslo nesmí obsahovat část e-mailu.</small></label>
        <label>Nové heslo znovu<input type="password" name="nove_heslo2" autocomplete="new-password" minlength="8" required></label>
        <button class="button button-primary" type="submit">Uložit nové heslo</button>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
