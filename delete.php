<?php
require_once __DIR__ . '/bootstrap.php';
$user = require_login();
$id = (int) ($_GET['id'] ?? $_POST['id_praxe'] ?? 0);
$practice = practice_for_user($spoj, $id, (int) $user['id']);
if (!$practice) {
    http_response_code(404);
    flash('error', 'Záznam praxe nebyl nalezen.');
    redirect('dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string) ($_POST['heslo'] ?? '');
    $stmt = $spoj->prepare('SELECT heslo_hash FROM uzivatele WHERE id_uzivatel = ?');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$account || !password_verify($password, $account['heslo_hash'])) {
        $error = 'Zadané heslo není správné.';
    } else {
        $stmt = $spoj->prepare('DELETE FROM praxe WHERE id_praxe = ? AND id_uzivatel_zak = ?');
        $stmt->bind_param('ii', $id, $user['id']);
        $stmt->execute();
        $stmt->close();
        flash('success', 'Záznam praxe byl smazán.');
        redirect('dashboard.php');
    }
}
$pageTitle = 'Smazat praxi';
require __DIR__ . '/header.php';
?>
<section class="content-card narrow-card">
    <p class="eyebrow">ODSTRANĚNÍ ZÁZNAMU</p><h1>Opravdu smazat praxi?</h1>
    <p class="muted">Tato akce je nevratná. Smaže se záznam i všechny související lokace, kontakty a pracovní časy.</p>
    <div class="delete-summary"><strong><?= h($practice['firma']) ?></strong><span><?= h(format_date($practice['datum_od'])) ?> – <?= h(format_date($practice['datum_do'])) ?></span></div>
    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?><input type="hidden" name="id_praxe" value="<?= $id ?>">
        <label>Pro potvrzení zadejte své heslo<input type="password" name="heslo" autocomplete="current-password" required></label>
        <div class="form-actions"><a class="button button-ghost" href="praxe_view.php?id=<?= $id ?>">Zrušit</a><button class="button button-danger" type="submit">Smazat praxi</button></div>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
