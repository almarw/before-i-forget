<?php
require_once 'includes/functions.php';

$user_id   = require_login();
$memory_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$memory_id || $memory_id <= 0) {
    flash('error', 'That memory could not be found.');
    redirect('dashboard.php');
}

$stmt = $pdo->prepare('SELECT * FROM memories WHERE id = ? AND user_id = ?');
$stmt->execute([$memory_id, $user_id]);
$original = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$original) {
    flash('error', 'That memory could not be found.');
    redirect('dashboard.php');
}

// A sealed capsule can't be opened (or edited) before its date
if (is_locked($original)) {
    flash('info', 'This time capsule is sealed until ' . nice_date($original['unlock_date']) . '.');
    redirect('memory.php?id=' . $memory_id);
}

$memory = $original;
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $result = handle_memory_post($original);
    $memory = array_merge($memory, $result['data']);

    if (!$result['ok']) {
        $error = $result['error'];
    } else {
        $d = $result['data'];
        try {
            $update = $pdo->prepare(
                'UPDATE memories
                 SET title = ?, description = ?, memory_date = ?, unlock_date = ?, mood = ?,
                     image_path = ?, audio_path = ?, video_path = ?
                 WHERE id = ? AND user_id = ?'
            );
            $update->execute([
                $d['title'], $d['description'], $d['memory_date'], $d['unlock_date'], $d['mood'],
                $d['image_path'], $d['audio_path'], $d['video_path'],
                $memory_id, $user_id,
            ]);

            // Old files are deleted only after the database update succeeded
            array_map('delete_media', $result['old_files']);

            flash('success', 'Your memory has been updated ✿');
            redirect('memory.php?id=' . $memory_id);

        } catch (PDOException $e) {
            array_map('delete_media', $result['new_files']);
            $error = 'Could not update your memory. Please try again.';
        }
    }
}

$mode       = 'edit';
$pageTitle  = 'Edit memory | Before I Forget';
$activePage = '';
require 'includes/header.php';
?>

<a href="memory.php?id=<?php echo (int)$memory_id; ?>" class="back-link"><?php echo icon('left', 16); ?> Back to memory</a>

<div class="page-head reveal">
    <span class="eyebrow"><?php echo icon('edit', 14); ?> Editing</span>
    <h1 class="display-sm">Keep it just the way you <em>remember</em> it</h1>
</div>

<?php require 'includes/memory_form.php'; ?>

<?php require 'includes/footer.php'; ?>
