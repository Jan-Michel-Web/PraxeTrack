<?php
require_once __DIR__ . '/bootstrap.php';
$id = (int) ($_GET['id'] ?? 0);
redirect('delete.php?id=' . $id);
