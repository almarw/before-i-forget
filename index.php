<?php
require_once 'includes/functions.php';

$loggedIn   = current_user_id() !== null;
$pageTitle  = 'Before I Forget — a home for the moments that matter';
$bodyClass  = 'is-landing';

$features = [
    ['image',    'Photos, voice & video', 'Attach a photo, record your voice right in the browser, or add a short video clip to any memory.'],
    ['lock',     'Time capsules',         'Seal a memory until a future date. It stays locked, with a live countdown, until the day it opens.'],
    ['sparkles', 'On this day',           'Rediscover what happened on today’s date in years past — every single day.'],
    ['heart',    'Mood insights',         'Tag how each moment felt and watch the emotional shape of your year appear.'],
    ['calendar', 'Calendar & timeline',   'Browse your life month by month on a photo calendar, or scroll a beautiful timeline.'],
    ['shield',   'Private by design',     'Hashed passwords, protected forms and memories that only you can ever see.'],
];

require 'includes/header.php';
?>

<section class="landing-hero">
    <div class="landing-copy reveal">
        <span class="eyebrow"><?php echo icon('sparkles', 15); ?> A personal memory archive</span>

        <h1 class="display">Some moments deserve more than a <em>photograph</em>.</h1>

        <p class="lead">
            Before I Forget is a quiet, private journal for the little things —
            the photo, the voice, the feeling — so they have somewhere to live forever.
        </p>

        <div class="hero-actions">
            <?php if ($loggedIn): ?>
                <a href="dashboard.php" class="btn btn-primary btn-lg">Open my journal <?php echo icon('right', 18); ?></a>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary btn-lg">Start your journal <?php echo icon('right', 18); ?></a>
                <a href="login.php" class="btn btn-ghost btn-lg">I already have an account</a>
            <?php endif; ?>
        </div>

        <div class="hero-proof">
            <span>📷 Photos</span><span>🎙️ Voice notes</span><span>🎬 Videos</span><span>🔒 Time capsules</span>
        </div>
    </div>

    <div class="polaroid-stack reveal" aria-hidden="true">
        <figure class="polaroid p1"><div class="ph ph-1">🌅</div><figcaption>summer by the sea</figcaption></figure>
        <figure class="polaroid p2"><div class="ph ph-2">☕</div><figcaption>grandma’s kitchen</figcaption></figure>
        <figure class="polaroid p3"><div class="ph ph-3">❄️</div><figcaption>our first snow</figcaption></figure>
        <div class="sticker">remember this ♡</div>
    </div>
</section>

<section class="features">
    <div class="section-head center reveal">
        <span class="eyebrow">Everything a memory needs</span>
        <h2 class="h2">Built for <em>remembering</em>, not scrolling.</h2>
    </div>

    <div class="feature-grid">
        <?php foreach ($features as [$ic, $title, $text]): ?>
            <div class="feature card reveal">
                <div class="feature-icon"><?php echo icon($ic, 22); ?></div>
                <h3><?php echo e($title); ?></h3>
                <p><?php echo e($text); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="cta-band reveal">
    <h2 class="h2">Your future self will <em>thank you</em>.</h2>
    <p>It takes less than a minute to save a moment. It lasts a lifetime.</p>
    <a href="<?php echo $loggedIn ? 'add_memory.php' : 'register.php'; ?>" class="btn btn-light btn-lg">
        Write your first memory
    </a>
</section>

<?php require 'includes/footer.php'; ?>
