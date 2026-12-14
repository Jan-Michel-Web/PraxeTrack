<?php
require_once __DIR__ . '/bootstrap.php';
$user = require_login();
$id = (int) ($_GET['id'] ?? 0);
$practice = practice_for_user($spoj, $id, (int) $user['id']);
if (!$practice) {
    http_response_code(404);
    flash('error', 'Záznam praxe nebyl nalezen.');
    redirect('dashboard.php');
}
$children = practice_children($spoj, $id);
$minutesTotal = 0;
foreach ($children['casy'] as $day) {
    $from = strtotime($day['od']);
    $to = strtotime($day['do']);
    if ($from && $to && $to > $from) $minutesTotal += (int) (($to - $from) / 60);
}
$pageTitle = 'Detail praxe';
require __DIR__ . '/header.php';
?>
<section class="content-card">
    <div class="section-heading"><div><p class="eyebrow">DETAIL ZÁZNAMU</p><h1><?= h($practice['firma']) ?></h1><p class="muted"><?= h($practice['skolni_rok']) ?> · <?= h($practice['trida']) ?></p></div><div class="detail-actions"><a class="button button-outline" href="praxe_form.php?id=<?= $id ?>">Upravit</a><a class="button button-ghost" href="dashboard.php">Zpět</a></div></div>
    <?php show_flash(); ?>
    <div class="detail-grid">
        <article class="detail-card"><span class="detail-label">Období praxe</span><strong><?= h(format_date($practice['datum_od'])) ?> – <?= h(format_date($practice['datum_do'])) ?></strong></article>
        <article class="detail-card"><span class="detail-label">Odpracovaná doba</span><strong><?= intdiv($minutesTotal, 60) ?> h <?= $minutesTotal % 60 ?> min</strong></article>
        <article class="detail-card"><span class="detail-label">Počet pracovních dnů</span><strong><?= count($children['casy']) ?></strong></article>
    </div>
    <?php if ($practice['poznamka']): ?><section class="detail-section"><h2>Poznámka</h2><p class="note-content"><?= nl2br(h($practice['poznamka'])) ?></p></section><?php endif; ?>
    <section class="detail-section"><h2>Lokace praxe</h2>
        <?php if (!$children['lokace']): ?><p class="muted">Žádné lokace nebyly zadány.</p><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Adresa</th><th>PSČ</th><th>Poznámka</th></tr></thead><tbody><?php foreach ($children['lokace'] as $location): ?><tr><td><?= h($location['ulice'] . ' ' . $location['popisne'] . ', ' . $location['mesto']) ?></td><td><?= h($location['psc']) ?></td><td><?= h($location['poznamka']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
    <section class="detail-section"><h2>Kontakty ve firmě</h2>
        <?php if (!$children['kontakty']): ?><p class="muted">Žádné kontakty nebyly zadány.</p><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Jméno</th><th>Telefon</th><th>E-mail</th><th>Poznámka</th></tr></thead><tbody><?php foreach ($children['kontakty'] as $contact): ?><tr><td><?= h($contact['jmeno'] . ' ' . $contact['prijmeni']) ?></td><td><?= h($contact['telefon']) ?></td><td><a href="mailto:<?= h($contact['email']) ?>"><?= h($contact['email']) ?></a></td><td><?= h($contact['poznamka']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
    <section class="detail-section"><h2>Pracovní doba</h2>
        <?php if (!$children['casy']): ?><p class="muted">Žádná pracovní doba nebyla zadána.</p><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Datum</th><th>Od</th><th>Do</th><th>Délka</th><th>Poznámka</th></tr></thead><tbody><?php foreach ($children['casy'] as $date => $time): $start = strtotime($time['od']); $end = strtotime($time['do']); $minutes = ($start && $end && $end > $start) ? (int) (($end-$start)/60) : 0; ?><tr><td><?= h(format_date($date)) ?></td><td><?= h($time['od']) ?></td><td><?= h($time['do']) ?></td><td><?= intdiv($minutes,60) ?> h <?= $minutes%60 ?> min</td><td><?= h($time['poznamka']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
    <div class="form-actions"><a class="button button-danger" href="delete.php?id=<?= $id ?>">Smazat záznam</a><a class="button button-primary" href="praxe_form.php?id=<?= $id ?>">Upravit záznam</a></div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
