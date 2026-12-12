<?php
require_once 'includes/functions.php';

$user_id = require_login();
$pwError = '';

/* ---------- Change password ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $u = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $u->execute([$user_id]);
    $row  = $u->fetch(PDO::FETCH_ASSOC);
    $hash = (string)($row['password'] ?? $row['PASSWORD'] ?? '');

    if (!password_verify($current, $hash)) {
        $pwError = 'Your current password is not correct.';
    } elseif (strlen($new) < 8) {
        $pwError = 'The new password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $pwError = 'The new passwords do not match.';
    } else {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user_id]);
        session_regenerate_id(true);
        flash('success', 'Your password has been changed 🔐');
        redirect('profile.php');
    }
}

/* ---------- User + insights ---------- */
$u = $pdo->prepare('SELECT username, email FROM users WHERE id = ?');
$u->execute([$user_id]);
$user = $u->fetch(PDO::FETCH_ASSOC);

$s = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            SUM(image_path IS NOT NULL AND image_path <> '') AS photos,
            SUM(audio_path IS NOT NULL AND audio_path <> '') AS audios,
            SUM(video_path IS NOT NULL AND video_path <> '') AS videos,
            SUM(unlock_date IS NOT NULL AND unlock_date > CURDATE()) AS capsules,
            SUM(YEAR(memory_date) = YEAR(CURDATE())) AS this_year,
            MIN(memory_date) AS first_date,
            SUM(CHAR_LENGTH(COALESCE(description, ''))) AS chars
     FROM memories WHERE user_id = ?"
);
$s->execute([$user_id]);
$stats = $s->fetch(PDO::FETCH_ASSOC);

$topMoodStmt = $pdo->prepare('SELECT mood, COUNT(*) c FROM memories WHERE user_id = ? GROUP BY mood ORDER BY c DESC LIMIT 1');
$topMoodStmt->execute([$user_id]);
$topMood = $topMoodStmt->fetchColumn();

$monthStmt = $pdo->prepare(
    'SELECT MONTH(memory_date) m, COUNT(*) c FROM memories WHERE user_id = ? GROUP BY m ORDER BY c DESC LIMIT 1'
);
$monthStmt->execute([$user_id]);
$busy = $monthStmt->fetch(PDO::FETCH_ASSOC);

$favCount = count(favorite_ids($pdo, $user_id));
$streak   = writing_streak($pdo, $user_id);
$words    = (int)round(((int)$stats['chars']) / 5.5);

$initial  = mb_strtoupper(mb_substr($user['username'], 0, 1));

$pageTitle  = 'Profile | Before I Forget';
$activePage = 'profile';
require 'includes/header.php';
?>

<section class="profile-head card reveal">
    <div class="avatar"><?php echo e($initial); ?></div>
    <div>
        <span class="eyebrow">Your journal</span>
        <h1 class="display-sm"><?php echo e($user['username']); ?></h1>
        <p class="muted"><?php echo e($user['email']); ?></p>
    </div>
    <a href="export.php" class="btn btn-soft profile-export"><?php echo icon('download', 16); ?> Download my memories</a>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <span class="eyebrow"><?php echo icon('sparkles', 14); ?> Insights</span>
            <h2 class="h2">Your story in <em>numbers</em></h2>
        </div>
    </div>

    <div class="insight-grid">
        <div class="insight card reveal"><strong><?php echo (int)$stats['total']; ?></strong><span>memories saved</span></div>
        <div class="insight card reveal"><strong><?php echo (int)$stats['this_year']; ?></strong><span>memories from <?php echo date('Y'); ?></span></div>
        <div class="insight card reveal"><strong><?php echo number_format($words); ?></strong><span>words written</span></div>
        <div class="insight card reveal"><strong><?php echo $streak; ?> 🔥</strong><span>day streak</span></div>
        <div class="insight card reveal"><strong><?php echo (int)$stats['photos']; ?></strong><span>photos</span></div>
        <div class="insight card reveal"><strong><?php echo (int)$stats['audios']; ?></strong><span>voice notes</span></div>
        <div class="insight card reveal"><strong><?php echo (int)$stats['videos']; ?></strong><span>videos</span></div>
        <div class="insight card reveal"><strong><?php echo $favCount; ?></strong><span>favorites</span></div>
        <div class="insight card reveal"><strong><?php echo (int)$stats['capsules']; ?> 🔒</strong><span>sealed capsules</span></div>
        <div class="insight card reveal"><strong><?php echo $topMood ? mood_emoji($topMood) : '—'; ?></strong><span>most common: <?php echo $topMood ? e($topMood) : 'none yet'; ?></span></div>
        <div class="insight card reveal"><strong><?php echo $busy ? e(date('M', mktime(0, 0, 0, (int)$busy['m'], 1))) : '—'; ?></strong><span>most memorable month</span></div>
        <div class="insight card reveal"><strong><?php echo $stats['first_date'] ? e(nice_date($stats['first_date'], 'Y')) : '—'; ?></strong><span>oldest memory</span></div>
    </div>
</section>

<section class="section split">
    <div class="card reveal">
        <span class="eyebrow"><?php echo icon('key', 14); ?> Security</span>
        <h3 class="h3">Change password</h3>

        <?php if ($pwError): ?>
            <div class="alert alert-error"><?php echo e($pwError); ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <?php echo csrf_field(); ?>
            <div class="field">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="field">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password" data-strength="#strength">
                <div class="strength" id="strength"><i></i><i></i><i></i><i></i><span></span></div>
            </div>
            <div class="field">
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary">Update password</button>
        </form>
    </div>

    <div class="card reveal">
        <span class="eyebrow"><?php echo icon('shield', 14); ?> Your data</span>
        <h3 class="h3">Private by design</h3>
        <ul class="check-list">
            <li>Passwords are stored as secure hashes — nobody can read them.</li>
            <li>Every form is protected against CSRF attacks.</li>
            <li>Uploads are checked by their real file type and renamed randomly.</li>
            <li>You can only ever see and change your own memories.</li>
        </ul>
        <a href="export.php" class="btn btn-ghost"><?php echo icon('download', 16); ?> Export everything as JSON</a>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
