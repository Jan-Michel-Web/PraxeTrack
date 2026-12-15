<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';

function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return isset($_SESSION['uzivatel']) && is_array($_SESSION['uzivatel'])
        ? $_SESSION['uzivatel']
        : null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user || empty($user['id'])) {
        redirect('login.php');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = (string) ($_POST['csrf_token'] ?? '');
    if ($provided === '' || !hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('Platnost formuláře vypršela. Vraťte se zpět a zkuste to znovu.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $item = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $class = $item['type'] === 'success' ? 'alert-success' : 'alert-error';
    echo '<div class="alert ' . $class . '" role="status">' . h($item['message']) . '</div>';
}

function date_is_valid(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function normalize_date_input(string $value): ?string
{
    $value = trim($value);
    if ($value === '') return null;

    if (preg_match('/^\d{1,2}\.\d{1,2}\.\d{4}$/', $value)) {
        $parsed = DateTimeImmutable::createFromFormat('!j.n.Y', $value);
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    } else {
        return null;
    }

    $errors = DateTimeImmutable::getLastErrors();
    if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return null;
    }
    return $parsed->format('Y-m-d');
}

function date_input_value(?string $date): string
{
    if (!$date) return '';
    if (date_is_valid($date)) {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed ? $parsed->format('d.m.Y') : $date;
    }
    return $date;
}

function is_czech_fixed_public_holiday(string $date): bool
{
    if (!date_is_valid($date)) return false;
    $monthDay = substr($date, 5, 5);
    return in_array($monthDay, [
        '01-01', // New Year's Day
        '05-01', // Labour Day
        '05-08', // Victory Day
        '07-05', // Saints Cyril and Methodius
        '07-06', // Jan Hus Day
        '09-28', // Czech Statehood Day
        '10-28', // Independent Czechoslovak State Day
        '11-17', // Struggle for Freedom and Democracy Day
        '12-24', // Christmas Eve
        '12-25', // Christmas Day
        '12-26', // St. Stephen's Day
    ], true);
}

function format_date(?string $date): string
{
    if (!$date) return '—';
    $timestamp = strtotime($date);
    return $timestamp ? date('d. m. Y', $timestamp) : h($date);
}

function format_datetime(?string $date): string
{
    if (!$date) return '—';
    $timestamp = strtotime($date);
    return $timestamp ? date('d. m. Y H:i', $timestamp) : h($date);
}

function password_policy_errors(string $password, string $email = ''): array
{
    $errors = [];
    $characterCount = preg_match_all('/./us', $password, $characters);
    if ($characterCount === false || $characterCount < 8) {
        $errors[] = 'Heslo musí mít alespoň 8 znaků.';
    }
    if (!preg_match('/\p{Ll}/u', $password)) {
        $errors[] = 'Heslo musí obsahovat alespoň jedno malé písmeno.';
    }
    if (!preg_match('/\p{Lu}/u', $password)) {
        $errors[] = 'Heslo musí obsahovat alespoň jedno velké písmeno.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Heslo musí obsahovat alespoň jednu číslici.';
    }

    $localPart = strstr($email, '@', true);
    if ($localPart !== false) {
        $emailParts = preg_split('/[^a-z0-9]+/i', $localPart, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($emailParts as $part) {
            if (strlen($part) >= 3 && stripos($password, $part) !== false) {
                $errors[] = 'Heslo nesmí obsahovat části uživatelského jména z e-mailové adresy.';
                break;
            }
        }
    }
    return $errors;
}

function practice_for_user(mysqli $db, int $practiceId, int $userId): ?array
{
    $stmt = $db->prepare('SELECT * FROM praxe WHERE id_praxe = ? AND id_uzivatel_zak = ?');
    $stmt->bind_param('ii', $practiceId, $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result ?: null;
}

function practice_children(mysqli $db, int $practiceId): array
{
    $data = ['lokace' => [], 'kontakty' => [], 'casy' => []];

    $stmt = $db->prepare('SELECT ulice, popisne_cislo AS popisne, mesto, psc, poznamka FROM praxe_lokace WHERE id_praxe = ? ORDER BY id_lokace');
    $stmt->bind_param('i', $practiceId);
    $stmt->execute();
    $data['lokace'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $db->prepare('SELECT jmeno, prijmeni, telefon, email, poznamka FROM praxe_kontakty WHERE id_praxe = ? ORDER BY id_kontakt');
    $stmt->bind_param('i', $practiceId);
    $stmt->execute();
    $data['kontakty'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $db->prepare('SELECT den_datum, cas_od, cas_do, poznamka FROM praxe_casy WHERE id_praxe = ? ORDER BY den_datum');
    $stmt->bind_param('i', $practiceId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $data['casy'][$row['den_datum']] = [
            'od' => substr($row['cas_od'], 0, 5),
            'do' => substr($row['cas_do'], 0, 5),
            'poznamka' => $row['poznamka'] ?? '',
        ];
    }
    $stmt->close();

    return $data;
}

function validate_practice_input(array $input, bool $allowExistingLongRange = false): array
{
    $errors = [];
    $rawStartDate = trim((string) ($input['datum_od'] ?? ''));
    $rawEndDate = trim((string) ($input['datum_do'] ?? ''));
    $normalizedStartDate = normalize_date_input($rawStartDate);
    $normalizedEndDate = normalize_date_input($rawEndDate);
    $practice = [
        'firma' => trim((string) ($input['firma'] ?? '')),
        'skolni_rok' => trim((string) ($input['skolni_rok'] ?? '')),
        'trida' => trim((string) ($input['trida'] ?? '')),
        'datum_od' => $normalizedStartDate ?? $rawStartDate,
        'datum_do' => $normalizedEndDate ?? $rawEndDate,
        'poznamka' => trim((string) ($input['poznamka'] ?? '')),
    ];

    if ($practice['firma'] === '') $errors[] = 'Vyplňte název firmy.';
    if (!preg_match('/^\d{4}\/\d{4}$/', $practice['skolni_rok'])) $errors[] = 'Školní rok musí být ve formátu RRRR/RRRR.';
    if ($practice['trida'] === '') {
        $errors[] = 'Vyplňte třídu.';
    } elseif (!preg_match('/^[0-9. ]+[\\p{L}]?$/u', $practice['trida'])) {
        $errors[] = 'Třída může obsahovat číslice, tečku, mezery a případně jedno koncové písmeno (např. 3.A).'
    }
    if ($normalizedStartDate === null || $normalizedEndDate === null) {
        $errors[] = 'Zadejte platná data ve formátu DD.MM.RRRR.';
    } elseif ($practice['datum_od'] > $practice['datum_do']) {
        $errors[] = 'Datum začátku praxe nesmí být po datu konce.';
    } else {
        $start = new DateTimeImmutable($practice['datum_od']);
        $end = new DateTimeImmutable($practice['datum_do']);
        $days = (int) $start->diff($end)->days + 1;
        if ($days > 14 && !$allowExistingLongRange) {
            $errors[] = 'Nová praxe může trvat maximálně 14 kalendářních dní. U již existující praxe lze zachovat její původní období.';
        }
    }

    $locations = [];
    $locationKeys = ['loc_ulice', 'loc_popisne_cislo', 'loc_mesto', 'loc_psc', 'loc_poznamka'];
    $locationArrays = [];
    foreach ($locationKeys as $key) {
        $locationArrays[$key] = is_array($input[$key] ?? null) ? $input[$key] : [];
    }
    $locationCount = max(array_map('count', $locationArrays));
    if ($locationCount > 10) $errors[] = 'Je možné zadat maximálně 10 lokací.';
    for ($i = 0; $i < min($locationCount, 10); $i++) {
        $row = [
            'ulice' => trim((string) ($locationArrays['loc_ulice'][$i] ?? '')),
            'popisne' => trim((string) ($locationArrays['loc_popisne_cislo'][$i] ?? '')),
            'mesto' => trim((string) ($locationArrays['loc_mesto'][$i] ?? '')),
            'psc' => preg_replace('/\s+/', '', trim((string) ($locationArrays['loc_psc'][$i] ?? ''))),
            'poznamka' => trim((string) ($locationArrays['loc_poznamka'][$i] ?? '')),
        ];
        if (implode('', $row) === '') continue;
        if ($row['ulice'] === '' || $row['popisne'] === '' || $row['mesto'] === '' || $row['psc'] === '') {
            $errors[] = 'U každé zadané lokace vyplňte ulici, číslo popisné, město a PSČ.';
            break;
        }
        if (!preg_match('/^\d{5}$/', $row['psc'])) {
            $errors[] = 'PSČ musí obsahovat přesně 5 číslic.';
            break;
        }
        $locations[] = $row;
    }

    $contacts = [];
    $contactKeys = ['kon_jmeno', 'kon_prijmeni', 'kon_tel', 'kon_email', 'kon_poznamka'];
    $contactArrays = [];
    foreach ($contactKeys as $key) {
        $contactArrays[$key] = is_array($input[$key] ?? null) ? $input[$key] : [];
    }
    $contactCount = max(array_map('count', $contactArrays));
    if ($contactCount > 10) $errors[] = 'Je možné zadat maximálně 10 kontaktů.';
    for ($i = 0; $i < min($contactCount, 10); $i++) {
        $row = [
            'jmeno' => trim((string) ($contactArrays['kon_jmeno'][$i] ?? '')),
            'prijmeni' => trim((string) ($contactArrays['kon_prijmeni'][$i] ?? '')),
            'telefon' => trim((string) ($contactArrays['kon_tel'][$i] ?? '')),
            'email' => trim((string) ($contactArrays['kon_email'][$i] ?? '')),
            'poznamka' => trim((string) ($contactArrays['kon_poznamka'][$i] ?? '')),
        ];
        if (implode('', $row) === '') continue;
        if ($row['jmeno'] === '' || $row['prijmeni'] === '' || $row['telefon'] === '' || $row['email'] === '') {
            $errors[] = 'U každého zadaného kontaktu vyplňte jméno, příjmení, telefon a e-mail.';
            break;
        }
        if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Zadejte platný e-mail u kontaktu ve firmě.';
            break;
        }
        if (!preg_match('/^[0-9+()\s.-]{6,25}$/', $row['telefon'])) {
            $errors[] = 'Telefon kontaktu obsahuje nepovolené znaky nebo je příliš krátký.';
            break;
        }
        $contacts[] = $row;
    }

    $timesInput = is_array($input['casy'] ?? null) ? $input['casy'] : [];
    $times = [];
    $expectedWeekdays = [];
    if (date_is_valid($practice['datum_od']) && date_is_valid($practice['datum_do']) && $practice['datum_od'] <= $practice['datum_do']) {
        $day = new DateTimeImmutable($practice['datum_od']);
        $end = new DateTimeImmutable($practice['datum_do']);
        $rangeLength = (int) $day->diff($end)->days + 1;
        if (($rangeLength <= 14 || $allowExistingLongRange) && $rangeLength <= 366) {
            while ($day <= $end) {
                $dateValue = $day->format('Y-m-d');
                if ((int) $day->format('N') <= 5 && !is_czech_fixed_public_holiday($dateValue)) {
                    $expectedWeekdays[] = $dateValue;
                }
                $day = $day->modify('+1 day');
            }
        }
    }
    if (count($expectedWeekdays) === 0
        && date_is_valid($practice['datum_od'])
        && date_is_valid($practice['datum_do'])
        && $practice['datum_od'] <= $practice['datum_do']
        && ((int) (new DateTimeImmutable($practice['datum_od']))->diff(new DateTimeImmutable($practice['datum_do']))->days + 1 <= 14 || $allowExistingLongRange)
    ) {
        $errors[] = 'Termín praxe musí obsahovat alespoň jeden pracovní den.';
    }
    foreach ($expectedWeekdays as $date) {
        $row = is_array($timesInput[$date] ?? null) ? $timesInput[$date] : [];
        $from = trim((string) ($row['od'] ?? ''));
        $to = trim((string) ($row['do'] ?? ''));
        $note = trim((string) ($row['poznamka'] ?? ''));
        if ($from === '' || $to === '') {
            $errors[] = 'Vyplňte začátek a konec pracovní doby pro každý pracovní den.';
            break;
        }
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $from) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $to)) {
            $errors[] = 'Čas musí být ve formátu HH:MM.';
            break;
        }
        [$fromHour, $fromMinute] = array_map('intval', explode(':', $from));
        [$toHour, $toMinute] = array_map('intval', explode(':', $to));
        $minutes = ($toHour * 60 + $toMinute) - ($fromHour * 60 + $fromMinute);
        if ($minutes <= 0) {
            $errors[] = 'Konec pracovní doby musí být později než začátek.';
            break;
        }
        if ($minutes < 360) {
            $errors[] = 'Minimální délka praxe v jednom pracovním dni je 6 hodin.';
            break;
        }
        $times[$date] = ['od' => $from . ':00', 'do' => $to . ':00', 'poznamka' => $note];
    }

    return [$errors, $practice, $locations, $contacts, $times, $expectedWeekdays];
}

function save_practice(mysqli $db, int $userId, array $practice, array $locations, array $contacts, array $times, ?int $practiceId = null): int
{
    $db->begin_transaction();
    try {
        if ($practiceId === null) {
            $stmt = $db->prepare('INSERT INTO praxe (id_uzivatel_zak, skolni_rok, trida, firma, datum_od, datum_do, poznamka) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('issssss', $userId, $practice['skolni_rok'], $practice['trida'], $practice['firma'], $practice['datum_od'], $practice['datum_do'], $practice['poznamka']);
            $stmt->execute();
            $practiceId = $db->insert_id;
            $stmt->close();
        } else {
            $stmt = $db->prepare('UPDATE praxe SET skolni_rok = ?, trida = ?, firma = ?, datum_od = ?, datum_do = ?, poznamka = ?, naposledy_upraven = CURRENT_TIMESTAMP WHERE id_praxe = ? AND id_uzivatel_zak = ?');
            $stmt->bind_param('ssssssii', $practice['skolni_rok'], $practice['trida'], $practice['firma'], $practice['datum_od'], $practice['datum_do'], $practice['poznamka'], $practiceId, $userId);
            $stmt->execute();
            $stmt->close();
            foreach (['praxe_lokace', 'praxe_kontakty', 'praxe_casy'] as $table) {
                $stmt = $db->prepare("DELETE FROM {$table} WHERE id_praxe = ?");
                $stmt->bind_param('i', $practiceId);
                $stmt->execute();
                $stmt->close();
            }
        }

        if ($locations) {
            $stmt = $db->prepare('INSERT INTO praxe_lokace (id_praxe, ulice, popisne_cislo, mesto, psc, poznamka) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($locations as $row) {
                $stmt->bind_param('isssss', $practiceId, $row['ulice'], $row['popisne'], $row['mesto'], $row['psc'], $row['poznamka']);
                $stmt->execute();
            }
            $stmt->close();
        }
        if ($contacts) {
            $stmt = $db->prepare('INSERT INTO praxe_kontakty (id_praxe, jmeno, prijmeni, telefon, email, poznamka) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($contacts as $row) {
                $stmt->bind_param('isssss', $practiceId, $row['jmeno'], $row['prijmeni'], $row['telefon'], $row['email'], $row['poznamka']);
                $stmt->execute();
            }
            $stmt->close();
        }
        if ($times) {
            $stmt = $db->prepare('INSERT INTO praxe_casy (id_praxe, den_datum, cas_od, cas_do, poznamka) VALUES (?, ?, ?, ?, ?)');
            foreach ($times as $date => $row) {
                $stmt->bind_param('issss', $practiceId, $date, $row['od'], $row['do'], $row['poznamka']);
                $stmt->execute();
            }
            $stmt->close();
        }

        $db->commit();
        return $practiceId;
    } catch (Throwable $exception) {
        $db->rollback();
        throw $exception;
    }
}
