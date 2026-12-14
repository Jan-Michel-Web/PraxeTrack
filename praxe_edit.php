<?php
require_once __DIR__ . '/bootstrap.php';
$id = (int) ($_GET['id'] ?? 0);
redirect('praxe_form.php' . ($id > 0 ? '?id=' . $id : ''));
