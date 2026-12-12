<?php
require_once 'includes/functions.php';

$user_id = require_login();

$stmt = $pdo->prepare(
    'SELECT id, title, description, memory_date, unlock_date, mood, image_path, audio_path, video_path, created_at
     FROM memories WHERE user_id = ? ORDER BY memory_date ASC, id ASC'
);
$stmt->execute([$user_id]);

$memories = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
    if (is_locked($m)) {
        // Keep sealed capsules secret, even in the export
        $m['description'] = null;
        $m['sealed'] = true;
    }
    $memories[] = $m;
}

$export = [
    'app'         => APP_NAME,
    'exported_at' => date('c'),
    'user'        => $_SESSION['username'] ?? '',
    'count'       => count($memories),
    'memories'    => $memories,
];

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="before-i-forget-' . date('Y-m-d') . '.json"');
echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
