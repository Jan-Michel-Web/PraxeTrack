<?php
require_once __DIR__ . '/bootstrap.php';
$user = require_login();
$practiceId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $practiceId > 0;
$existing = null;
$children = ['lokace' => [], 'kontakty' => [], 'casy' => []];
if ($isEdit) {
    $existing = practice_for_user($spoj, $practiceId, (int) $user['id']);
    if (!$existing) {
        http_response_code(404);
        flash('error', 'Požadovaná praxe nebyla nalezena.');
        redirect('dashboard.php');
    }
    $children = practice_children($spoj, $practiceId);
}

$practice = $existing ?: ['firma' => '', 'skolni_rok' => date('Y') . '/' . (date('Y') + 1), 'trida' => '', 'datum_od' => '', 'datum_do' => '', 'poznamka' => ''];
$locations = $children['lokace'];
$contacts = $children['kontakty'];
$times = $children['casy'];
$errors = [];
$allowExistingLongRange = $isEdit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $postedStartDate = normalize_date_input((string) ($_POST['datum_od'] ?? ''));
    $postedEndDate = normalize_date_input((string) ($_POST['datum_do'] ?? ''));
    $allowExistingLongRange = $isEdit
        && $postedStartDate === $existing['datum_od']
        && $postedEndDate === $existing['datum_do'];
    [$errors, $practice, $locations, $contacts, $times, $expectedWeekdays] = validate_practice_input($_POST, $allowExistingLongRange);
    if (!$errors) {
        try {
            $savedId = save_practice($spoj, (int) $user['id'], $practice, $locations, $contacts, $times, $isEdit ? $practiceId : null);
            flash('success', $isEdit ? 'Záznam praxe byl upraven.' : 'Praxe byla úspěšně přidána.');
            redirect('praxe_view.php?id=' . $savedId);
        } catch (Throwable $exception) {
            error_log('Saving practice failed: ' . $exception->getMessage());
            $errors[] = 'Záznam se nepodařilo uložit. Zkontrolujte databázi a zkuste to znovu.';
        }
    }
    $rawLocations = [];
    $maxLocations = max(count($_POST['loc_ulice'] ?? []), count($_POST['loc_popisne_cislo'] ?? []), count($_POST['loc_mesto'] ?? []), count($_POST['loc_psc'] ?? []), count($_POST['loc_poznamka'] ?? []));
    for ($i = 0; $i < $maxLocations; $i++) $rawLocations[] = ['ulice' => $_POST['loc_ulice'][$i] ?? '', 'popisne' => $_POST['loc_popisne_cislo'][$i] ?? '', 'mesto' => $_POST['loc_mesto'][$i] ?? '', 'psc' => $_POST['loc_psc'][$i] ?? '', 'poznamka' => $_POST['loc_poznamka'][$i] ?? ''];
    if ($rawLocations) $locations = $rawLocations;

    $rawContacts = [];
    $maxContacts = max(count($_POST['kon_jmeno'] ?? []), count($_POST['kon_prijmeni'] ?? []), count($_POST['kon_tel'] ?? []), count($_POST['kon_email'] ?? []), count($_POST['kon_poznamka'] ?? []));
    for ($i = 0; $i < $maxContacts; $i++) $rawContacts[] = ['jmeno' => $_POST['kon_jmeno'][$i] ?? '', 'prijmeni' => $_POST['kon_prijmeni'][$i] ?? '', 'telefon' => $_POST['kon_tel'][$i] ?? '', 'email' => $_POST['kon_email'][$i] ?? '', 'poznamka' => $_POST['kon_poznamka'][$i] ?? ''];
    if ($rawContacts) $contacts = $rawContacts;
    $times = is_array($_POST['casy'] ?? null) ? $_POST['casy'] : [];
}

$allDays = [];
if (date_is_valid((string) $practice['datum_od']) && date_is_valid((string) $practice['datum_do']) && $practice['datum_od'] <= $practice['datum_do']) {
    $day = new DateTimeImmutable($practice['datum_od']);
    $end = new DateTimeImmutable($practice['datum_do']);
    $rangeLength = (int) $day->diff($end)->days + 1;
    if (($rangeLength <= 14 || $allowExistingLongRange) && $rangeLength <= 366) {
        while ($day <= $end) {
            $dateValue = $day->format('Y-m-d');
            if ((int) $day->format('N') <= 5 && !is_czech_fixed_public_holiday($dateValue)) {
                $allDays[$dateValue] = $times[$dateValue] ?? ['od' => '', 'do' => '', 'poznamka' => ''];
            }
            $day = $day->modify('+1 day');
        }
    }
}
// When dates are incomplete/invalid, keep posted time rows visible so fixing
// the date does not discard values the user already entered. Do not restore legacy
// saved rows for weekends/holidays when simply opening an existing record.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($times as $date => $time) {
        if (date_is_valid((string) $date) && !isset($allDays[$date])) {
            $allDays[$date] = $time;
        }
    }
}
ksort($allDays);
$pageTitle = $isEdit ? 'Upravit praxi' : 'Přidat praxi';
require __DIR__ . '/header.php';
?>
<section class="content-card form-page">
    <div class="section-heading"><div><p class="eyebrow">EVIDENCE PRAXE</p><h1><?= $isEdit ? 'Upravit záznam' : 'Nová odborná praxe' ?></h1><p class="muted">Vyplňte základní informace a doplňte lokace, kontakty a pracovní dobu.</p></div><a class="button button-ghost" href="dashboard.php">← Zpět</a></div>
    <?php if ($errors): ?><div class="alert alert-error"><strong>Zkontrolujte prosím následující údaje:</strong><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" id="practice-form" class="form-stack">
        <?= csrf_field() ?>
        <fieldset class="form-section"><legend>01 · Základní informace</legend>
            <div class="form-grid two-columns">
                <label class="wide-field">Firma / organizace<input type="text" name="firma" maxlength="190" required value="<?= h($practice['firma']) ?>" placeholder="Název firmy"></label>
                <label>Školní rok<input type="text" name="skolni_rok" pattern="\d{4}/\d{4}" required value="<?= h($practice['skolni_rok']) ?>" placeholder="2026/2027"></label>
                <label>Třída<input type="text" name="trida" maxlength="20" required value="<?= h($practice['trida']) ?>" placeholder="Např. 4.A"></label>
                <label>Praxe od<input type="text" name="datum_od" id="datum_od" inputmode="text" autocomplete="off" maxlength="10" placeholder="DD.MM.RRRR" value="<?= h(date_input_value($practice['datum_od'])) ?>"></label>
                <label>Praxe do<input type="text" name="datum_do" id="datum_do" inputmode="text" autocomplete="off" maxlength="10" placeholder="DD.MM.RRRR" value="<?= h(date_input_value($practice['datum_do'])) ?>"></label>
                <label class="wide-field">Poznámka<textarea name="poznamka" rows="3" placeholder="Nepovinná poznámka k praxi…"><?= h($practice['poznamka']) ?></textarea></label>
            </div>
        </fieldset>

        <fieldset class="form-section"><legend>02 · Lokace praxe <span class="optional">nepovinné · max. 10</span></legend>
            <div id="location-rows" class="repeat-list">
                <?php foreach ($locations as $location): ?>
                <div class="repeat-card location-row">
                    <div class="form-grid four-columns">
                        <label>Ulice<input name="loc_ulice[]" value="<?= h($location['ulice'] ?? '') ?>"></label>
                        <label>Číslo popisné<input name="loc_popisne_cislo[]" value="<?= h($location['popisne'] ?? '') ?>"></label>
                        <label>Město<input name="loc_mesto[]" value="<?= h($location['mesto'] ?? '') ?>"></label>
                        <label>PSČ<input name="loc_psc[]" inputmode="numeric" maxlength="6" value="<?= h($location['psc'] ?? '') ?>"></label>
                        <label class="wide-field">Poznámka<textarea name="loc_poznamka[]" rows="2"><?= h($location['poznamka'] ?? '') ?></textarea></label>
                    </div>
                    <button class="remove-row" type="button" data-remove-row>Odebrat lokaci</button>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="button button-outline" type="button" id="add-location">＋ Přidat lokaci</button>
        </fieldset>

        <fieldset class="form-section"><legend>03 · Kontakty ve firmě <span class="optional">nepovinné · max. 10</span></legend>
            <div id="contact-rows" class="repeat-list">
                <?php foreach ($contacts as $contact): ?>
                <div class="repeat-card contact-row">
                    <div class="form-grid four-columns">
                        <label>Jméno<input name="kon_jmeno[]" value="<?= h($contact['jmeno'] ?? '') ?>"></label>
                        <label>Příjmení<input name="kon_prijmeni[]" value="<?= h($contact['prijmeni'] ?? '') ?>"></label>
                        <label>Telefon<input type="tel" name="kon_tel[]" value="<?= h($contact['telefon'] ?? '') ?>"></label>
                        <label>E-mail<input type="email" name="kon_email[]" value="<?= h($contact['email'] ?? '') ?>"></label>
                        <label class="wide-field">Poznámka<textarea name="kon_poznamka[]" rows="2"><?= h($contact['poznamka'] ?? '') ?></textarea></label>
                    </div>
                    <button class="remove-row" type="button" data-remove-row>Odebrat kontakt</button>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="button button-outline" type="button" id="add-contact">＋ Přidat kontakt</button>
        </fieldset>

        <fieldset class="form-section"><legend>04 · Pracovní doba <span class="required-note">povinné · min. 6 hodin denně</span></legend>
            <p class="muted small-text">Po zadání období se automaticky vytvoří řádky pro pracovní dny. Víkendy a státní svátky s pevným datem se nezapočítávají.</p>
            <div class="global-time"><label>Od<input type="time" id="global-from"></label><label>Do<input type="time" id="global-to"></label><button class="button button-outline" type="button" id="apply-times">Použít pro všechny dny</button></div>
            <div id="time-rows" class="time-list">
                <?php foreach ($allDays as $date => $time): ?>
                <div class="time-row"><strong><?= h(format_date($date)) ?></strong><input type="hidden" name="time_dates[]" value="<?= h($date) ?>"><label>Od<input type="time" name="casy[<?= h($date) ?>][od]" required value="<?= h($time['od'] ?? '') ?>"></label><label>Do<input type="time" name="casy[<?= h($date) ?>][do]" required value="<?= h($time['do'] ?? '') ?>"></label><label class="time-note">Poznámka<input name="casy[<?= h($date) ?>][poznamka]" value="<?= h($time['poznamka'] ?? '') ?>" placeholder="Volitelné"></label></div>
                <?php endforeach; ?>
                <?php if (!$allDays): ?><div class="inline-empty">Nejprve vyberte datum začátku a konce praxe.</div><?php endif; ?>
            </div>
        </fieldset>
        <div class="form-actions"><a class="button button-ghost" href="dashboard.php">Zrušit</a><button class="button button-primary" type="submit"><?= $isEdit ? 'Uložit změny' : 'Uložit praxi' ?></button></div>
    </form>
</section>
<script>
(() => {
    const locationRows = document.getElementById('location-rows');
    const contactRows = document.getElementById('contact-rows');
    const timeRows = document.getElementById('time-rows');
    const fromDate = document.getElementById('datum_od');
    const toDate = document.getElementById('datum_do');

    function field(label, name, type = 'text', wide = false) {
        const wrapper = document.createElement('label');
        if (wide) wrapper.className = 'wide-field';
        wrapper.append(document.createTextNode(label));
        const input = document.createElement(type === 'textarea' ? 'textarea' : 'input');
        if (type !== 'textarea') input.type = type;
        else input.rows = 2;
        input.name = name;
        wrapper.append(input);
        return wrapper;
    }

    function addRow(container, className, fields, removeText, limit) {
        if (container.children.length >= limit) {
            alert(`Je možné přidat maximálně ${limit} položek.`);
            return;
        }
        const card = document.createElement('div');
        card.className = `repeat-card ${className}`;
        const grid = document.createElement('div');
        grid.className = 'form-grid four-columns';
        fields.forEach(config => grid.append(field(...config)));
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'remove-row';
        remove.textContent = removeText;
        remove.addEventListener('click', () => card.remove());
        card.append(grid, remove);
        container.append(card);
    }

    document.getElementById('add-location').addEventListener('click', () => addRow(locationRows, 'location-row', [
        ['Ulice','loc_ulice[]'],['Číslo popisné','loc_popisne_cislo[]'],['Město','loc_mesto[]'],['PSČ','loc_psc[]'],['Poznámka','loc_poznamka[]','textarea',true]
    ], 'Odebrat lokaci', 10));
    document.getElementById('add-contact').addEventListener('click', () => addRow(contactRows, 'contact-row', [
        ['Jméno','kon_jmeno[]'],['Příjmení','kon_prijmeni[]'],['Telefon','kon_tel[]','tel'],['E-mail','kon_email[]','email'],['Poznámka','kon_poznamka[]','textarea',true]
    ], 'Odebrat kontakt', 10));

    function parseDate(value) {
        const match = value.trim().match(/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/);
        let year, month, day;
        if (match) {
            day = Number(match[1]);
            month = Number(match[2]);
            year = Number(match[3]);
        } else if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            [year, month, day] = value.split('-').map(Number);
        } else {
            return null;
        }
        const parsed = new Date(Date.UTC(year, month - 1, day));
        if (parsed.getUTCFullYear() !== year || parsed.getUTCMonth() !== month - 1 || parsed.getUTCDate() !== day) return null;
        return parsed;
    }
    function isFixedCzechHoliday(date) {
        const monthDay = isoDate(date).slice(5);
        return new Set(['01-01','05-01','05-08','07-05','07-06','09-28','10-28','11-17','12-24','12-25','12-26']).has(monthDay);
    }
    function isoDate(date) { return date.toISOString().slice(0, 10); }
    function generateTimeRows() {
        const start = parseDate(fromDate.value);
        const end = parseDate(toDate.value);
        if (!start || !end) return;
        if (start > end) return;
        const length = Math.round((end - start) / 86400000) + 1;
        if (length > 14) return;
        const previous = {};
        timeRows.querySelectorAll('.time-row').forEach(row => {
            const date = row.querySelector('input[type="hidden"]')?.value;
            if (date) previous[date] = {
                from: row.querySelector('input[name$="[od]"]').value,
                to: row.querySelector('input[name$="[do]"]').value,
                note: row.querySelector('input[name$="[poznamka]"]').value
            };
        });
        timeRows.replaceChildren();
        let count = 0;
        for (let date = new Date(start); date <= end; date.setUTCDate(date.getUTCDate() + 1)) {
            const weekday = date.getUTCDay();
            if (weekday === 0 || weekday === 6 || isFixedCzechHoliday(date)) continue;
            count++;
            const value = isoDate(date);
            const row = document.createElement('div');
            row.className = 'time-row';
            const title = document.createElement('strong');
            title.textContent = new Intl.DateTimeFormat('cs-CZ', {day:'numeric', month:'numeric', year:'numeric', timeZone:'UTC'}).format(date);
            const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'time_dates[]'; hidden.value = value;
            const fromLabel = field('Od', `casy[${value}][od]`, 'time');
            const toLabel = field('Do', `casy[${value}][do]`, 'time');
            const noteLabel = field('Poznámka', `casy[${value}][poznamka]`, 'text', false); noteLabel.className = 'time-note';
            fromLabel.querySelector('input').required = true;
            toLabel.querySelector('input').required = true;
            if (previous[value]) {
                fromLabel.querySelector('input').value = previous[value].from;
                toLabel.querySelector('input').value = previous[value].to;
                noteLabel.querySelector('input').value = previous[value].note;
            }
            row.append(title, hidden, fromLabel, toLabel, noteLabel);
            timeRows.append(row);
        }
        if (!count) {
            const empty = document.createElement('div'); empty.className = 'inline-empty'; empty.textContent = 'Zvolené období neobsahuje žádný pracovní den.'; timeRows.append(empty);
        }
    }
    fromDate.addEventListener('change', generateTimeRows);
    toDate.addEventListener('change', generateTimeRows);
    document.getElementById('apply-times').addEventListener('click', () => {
        const from = document.getElementById('global-from').value;
        const to = document.getElementById('global-to').value;
        if (!from || !to) { alert('Nejprve vyplňte oba globální časy.'); return; }
        timeRows.querySelectorAll('input[name$="[od]"]').forEach(input => input.value = from);
        timeRows.querySelectorAll('input[name$="[do]"]').forEach(input => input.value = to);
    });
    document.querySelectorAll('[data-remove-row]').forEach(button => button.addEventListener('click', () => button.closest('.repeat-card').remove()));
})();
</script>
<?php require __DIR__ . '/footer.php'; ?>
