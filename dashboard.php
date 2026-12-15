<?php
require_once __DIR__ . '/bootstrap.php';
$user = require_login();
$stmt = $spoj->prepare('SELECT * FROM praxe WHERE id_uzivatel_zak = ? ORDER BY naposledy_upraven DESC, vytvoreno DESC, id_praxe DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$practices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$total = count($practices);
$pageTitle = 'Moje praxe';
require __DIR__ . '/header.php';
?>
<section class="dashboard-hero">
    <div><p class="eyebrow">OSOBNÍ PŘEHLED</p><h1>Ahoj, <?= h($user['jmeno']) ?>.</h1><p class="muted">Tady najdete všechny své záznamy odborné praxe.</p></div>
    <a class="button button-primary" href="praxe_form.php"><span aria-hidden="true">＋</span> Přidat praxi</a>
</section>
<?php show_flash(); ?>
<div class="stats-grid">
    <article class="stat-card"><span class="stat-icon">▤</span><div><span class="stat-label">Celkem záznamů</span><strong><?= $total ?></strong></div></article>
    <article class="stat-card"><span class="stat-icon">◷</span><div><span class="stat-label">Poslední aktivita</span><strong class="stat-date"><?= $practices ? format_datetime($practices[0]['naposledy_upraven']) : 'Zatím žádná' ?></strong></div></article>
</div>
<section class="content-card">
    <div class="section-heading"><div><p class="eyebrow">EVIDENCE</p><h2>Moje odborné praxe</h2></div><span class="count-pill"><?= $total ?> <?= $total === 1 ? 'záznam' : ($total >= 2 && $total <= 4 ? 'záznamy' : 'záznamů') ?></span></div>
    <?php if (!$practices): ?>
        <div class="empty-state"><div class="empty-icon">▤</div><h3>Zatím tu nic není</h3><p class="muted">Přidejte první záznam a mějte všechny informace o praxi přehledně na jednom místě.</p><a class="button button-primary" href="praxe_form.php">Přidat první praxi</a></div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Firma</th><th>Školní rok</th><th>Třída</th><th>Období</th><th>Upraveno</th><th class="actions-heading">Akce</th></tr></thead><tbody>
        <?php foreach ($practices as $practice): ?>
            <tr>
                <td data-label="Firma"><strong><?= h($practice['firma']) ?></strong></td>
                <td data-label="Školní rok"><?= h($practice['skolni_rok']) ?></td>
                <td data-label="Třída"><?= h($practice['trida']) ?></td>
                <td data-label="Období"><?= h(format_date($practice['datum_od'])) ?> – <?= h(format_date($practice['datum_do'])) ?></td>
                <td data-label="Upraveno"><?= h(format_datetime($practice['naposledy_upraven'])) ?></td>
                <td data-label="Akce"><div class="row-actions"><a class="icon-button" href="praxe_view.php?id=<?= (int) $practice['id_praxe'] ?>" title="Detail" aria-label="Detail">↗</a><a class="icon-button" href="praxe_form.php?id=<?= (int) $practice['id_praxe'] ?>" title="Upravit" aria-label="Upravit">✎</a><a class="icon-button danger" href="delete.php?id=<?= (int) $practice['id_praxe'] ?>" title="Smazat" aria-label="Smazat">×</a></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
