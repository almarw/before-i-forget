<?php
require_once 'includes/functions.php';

if (current_user_id()) {
    redirect('dashboard.php');
}

$error = '';
$login = '';

// Simple brute-force protection: 5 wrong tries = wait 60 seconds
$attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
$waitFor  = max(0, $attempts['until'] - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $login    = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($waitFor > 0) {
        $error = "Too many attempts. Please wait $waitFor seconds and try again.";
    } elseif ($login === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // works whether the column is called "password" or "PASSWORD"
        $hash = $user ? (string)($user['password'] ?? $user['PASSWORD'] ?? '') : '';

        if ($user && password_verify($password, $hash)) {
            session_regenerate_id(true);
            unset($_SESSION['login_attempts']);

            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['username'] = $user['username'];

            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            flash('success', 'Welcome back, ' . $user['username'] . ' ♡');
            redirect('dashboard.php');
        }

        $attempts['count']++;
        if ($attempts['count'] >= 5) {
            $attempts = ['count' => 0, 'until' => time() + 60];
        }
        $_SESSION['login_attempts'] = $attempts;
        $error = 'Invalid username/email or password.';
    }
}

$pageTitle = 'Log in | Before I Forget';
$bodyClass = 'is-auth';
require 'includes/header.php';
?>

<section class="auth">

    <div class="auth-art reveal" aria-hidden="true">
        <div class="auth-quote">
            <span class="eyebrow">Welcome back</span>
            <p>“The things we write down are the things we get to keep.”</p>
        </div>
        <div class="auth-polaroids">
            <figure class="polaroid p1"><div class="ph ph-1">🌅</div><figcaption>golden hour</figcaption></figure>
            <figure class="polaroid p2"><div class="ph ph-2">🎂</div><figcaption>my 20th birthday</figcaption></figure>
        </div>
    </div>

    <div class="auth-card card reveal">
        <h1 class="h2">Welcome <em>back</em></h1>
        <p class="muted">Your memories are waiting for you.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <?php echo csrf_field(); ?>

            <div class="field">
                <label for="login">Username or email</label>
                <div class="input-wrap">
                    <span class="input-icon"><?php echo icon('user', 18); ?></span>
                    <input type="text" id="login" name="login" required autocomplete="username"
                           placeholder="you@example.com" value="<?php echo e($login); ?>">
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <span class="input-icon"><?php echo icon('key', 18); ?></span>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           placeholder="Your password">
                    <button type="button" class="pw-toggle" data-toggle-password aria-label="Show password"><?php echo icon('eye', 18); ?></button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">Log in</button>
        </form>

        <p class="auth-switch">New here? <a href="register.php">Create your journal</a></p>
    </div>

</section>

<?php require 'includes/footer.php'; ?>
