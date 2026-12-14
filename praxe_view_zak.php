<?php
require_once __DIR__ . '/bootstrap.php';
$id = (int) ($_GET['id'] ?? 0);
redirect('praxe_view.php?id=' . $id);
