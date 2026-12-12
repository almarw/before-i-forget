<?php
require_once 'includes/functions.php';

$user_id = require_login();

$stmt = $pdo->prepare('SELECT id FROM memories WHERE user_id = ? AND ' . UNLOCKED_SQL . ' ORDER BY RAND() LIMIT 1');
$stmt->execute([$user_id]);
$id = $stmt->fetchColumn();

if (!$id) {
    flash('info', 'Add a memory first — then I can surprise you ✨');
    redirect('dashboard.php');
}

redirect('memory.php?id=' . (int)$id);
