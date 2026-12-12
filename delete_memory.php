<?php
require_once 'includes/functions.php';

$user_id = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

$memory_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$memory_id || $memory_id <= 0) {
    redirect('dashboard.php');
}

$stmt = $pdo->prepare('SELECT image_path, audio_path, video_path FROM memories WHERE id = ? AND user_id = ?');
$stmt->execute([$memory_id, $user_id]);
$memory = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$memory) {
    redirect('dashboard.php');
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM favorites WHERE memory_id = ? AND user_id = ?')->execute([$memory_id, $user_id]);
    $pdo->prepare('DELETE FROM memories WHERE id = ? AND user_id = ?')->execute([$memory_id, $user_id]);
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('error', 'Could not delete the memory. Please try again.');
    redirect('memory.php?id=' . $memory_id);
}

// Remove photo, audio and video files from the server
delete_media($memory['image_path']);
delete_media($memory['audio_path']);
delete_media($memory['video_path']);

flash('info', 'The memory was deleted.');
redirect('dashboard.php');
