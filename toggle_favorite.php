<?php
require_once 'includes/functions.php';

$user_id = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

$back      = safe_back('dashboard.php');
$memory_id = filter_input(INPUT_POST, 'memory_id', FILTER_VALIDATE_INT);

if (!$memory_id || $memory_id <= 0) {
    redirect($back);
}

try {
    // The memory must belong to the logged-in user
    $check = $pdo->prepare('SELECT id FROM memories WHERE id = ? AND user_id = ?');
    $check->execute([$memory_id, $user_id]);
    if (!$check->fetch()) {
        redirect($back);
    }

    $fav = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND memory_id = ?');
    $fav->execute([$user_id, $memory_id]);

    if ($fav->fetch()) {
        $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND memory_id = ?')->execute([$user_id, $memory_id]);
        flash('info', 'Removed from favorites.');
    } else {
        $pdo->prepare('INSERT INTO favorites (user_id, memory_id) VALUES (?, ?)')->execute([$user_id, $memory_id]);
        flash('success', 'Added to favorites ♥');
    }
} catch (PDOException $e) {
    flash('error', 'Something went wrong. Please try again.');
}

// Go back to the page the user came from (dashboard, favorites, memory…)
redirect($back);
