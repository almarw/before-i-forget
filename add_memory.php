<?php
require_once 'includes/functions.php';

$user_id = require_login();
$error   = '';

$memory = [
    'title'       => '',
    'description' => '',
    // calendar.php can pre-fill the date: add_memory.php?date=2026-05-14
    'memory_date' => (is_valid_date($_GET['date'] ?? '') && $_GET['date'] <= today()) ? $_GET['date'] : today(),
    'mood'        => '',
    'unlock_date' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $result = handle_memory_post(null);
    $memory = array_merge($memory, $result['data']);

    if (!$result['ok']) {
        $error = $result['error'];
    } else {
        $d = $result['data'];
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO memories
                 (user_id, title, description, memory_date, unlock_date, mood, image_path, audio_path, video_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $user_id, $d['title'], $d['description'], $d['memory_date'], $d['unlock_date'],
                $d['mood'], $d['image_path'], $d['audio_path'], $d['video_path'],
            ]);

            $newId = (int)$pdo->lastInsertId();

            if ($d['unlock_date']) {
                flash('success', 'Your time capsule is sealed until ' . nice_date($d['unlock_date']) . ' 🔒');
            } else {
                flash('success', 'Memory saved. It will be here whenever you need it ♡');
            }
            redirect('memory.php?id=' . $newId);

        } catch (PDOException $e) {
            array_map('delete_media', $result['new_files']);
            $error = 'Could not save your memory. Please try again.';
        }
    }
}

$mode       = 'add';
$pageTitle  = 'New memory | Before I Forget';
$activePage = 'add';
require 'includes/header.php';
?>

<div class="page-head reveal">
    <span class="eyebrow"><?php echo icon('sparkles', 14); ?> A new page in your story</span>
    <h1 class="display-sm">Add a new <em>memory</em></h1>
    <p class="lead">Every little moment deserves to be remembered.</p>
</div>

<?php require 'includes/memory_form.php'; ?>

<?php require 'includes/footer.php'; ?>
