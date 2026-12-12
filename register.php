<?php
require_once 'includes/functions.php';

if (current_user_id()) {
    redirect('dashboard.php');
}

$error    = '';
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if ($username === '' || $email === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $error = 'Username must be 3–30 characters: letters, numbers, dots or underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
            $check->execute([$username, $email]);

            if ($check->fetch()) {
                $error = 'That username or email is already taken.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
                $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);

                // Log the new user in straight away
                session_regenerate_id(true);
                $_SESSION['user_id']  = (int)$pdo->lastInsertId();
                $_SESSION['username'] = $username;

                flash('success', 'Welcome, ' . $username . '! Your journal is ready ✿');
                redirect('dashboard.php');
            }
        } catch (PDOException $e) {
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Create account | Before I Forget';
$bodyClass = 'is-auth';
require 'includes/header.php';
?>

<section class="auth">

    <div class="auth-art reveal" aria-hidden="true">
        <div class="auth-quote">
            <span class="eyebrow">Start today</span>
            <p>“One day you’ll be so glad you wrote this down.”</p>
        </div>
        <div class="auth-polaroids">
            <figure class="polaroid p1"><div class="ph ph-3">🌙</div><figcaption>late night talks</figcaption></figure>
            <figure class="polaroid p2"><div class="ph ph-1">🌻</div><figcaption>the sunflower field</figcaption></figure>
        </div>
    </div>

    <div class="auth-card card reveal">
        <h1 class="h2">Create your <em>journal</em></h1>
        <p class="muted">Free, private, and only yours.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <?php echo csrf_field(); ?>

            <div class="field">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <span class="input-icon"><?php echo icon('user', 18); ?></span>
                    <input type="text" id="username" name="username" required maxlength="30"
                           autocomplete="username" placeholder="sara_k" value="<?php echo e($username); ?>">
                </div>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <div class="input-wrap">
                    <span class="input-icon"><?php echo icon('mail', 18); ?></span>
                    <input type="email" id="email" name="email" required maxlength="150"
                           autocomplete="email" placeholder="you@example.com" value="<?php echo e($email); ?>">
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <span class="input-icon"><?php echo icon('key', 18); ?></span>
                    <input type="password" id="password" name="password" required minlength="8"
                           autocomplete="new-password" placeholder="At least 8 characters" data-strength="#strength">
                    <button type="button" class="pw-toggle" data-toggle-password aria-label="Show password"><?php echo icon('eye', 18); ?></button>
                </div>
                <div class="strength" id="strength"><i></i><i></i><i></i><i></i><span></span></div>
            </div>

            <div class="field">
                <label for="confirm_password">Confirm password</label>
                <div class="input-wrap">
                    <span class="input-icon"><?php echo icon('key', 18); ?></span>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           autocomplete="new-password" placeholder="Type it again">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </div>

</section>

<?php require 'includes/footer.php'; ?>
