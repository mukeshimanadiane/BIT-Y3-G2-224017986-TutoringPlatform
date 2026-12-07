<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Find a tutor and book a one-to-one learning session.">
    <title><?= e($title ?? 'Online Tutoring Platform') ?> · Tutorly</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/styles.css')) ?>">
    <script src="<?= e(app_url('assets/app.js')) ?>" defer></script>
</head>
<body data-app-base="<?= e(app_url()) ?>">
<header class="site-header">
    <a class="brand" href="<?= e(app_url('tutors')) ?>" aria-label="Tutorly home"><span class="brand-mark">T</span> tutorly</a>
    <nav aria-label="Main navigation">
        <a href="<?= e(app_url('tutors')) ?>">Find a tutor</a>
        <?php if (current_user()): ?>
            <a href="<?= e(app_url('sessions')) ?>">My sessions</a>
            <?php if (current_user()['role'] === 'student'): ?>
                <a href="<?= e(app_url('student')) ?>">Student dashboard</a>
            <?php endif; ?>
            <?php if (current_user()['role'] === 'tutor'): ?>
                <a href="<?= e(app_url('profile')) ?>">Tutor profile</a>
            <?php endif; ?>
            <span class="nav-user"><?= e(current_user()['username']) ?></span>
            <form class="nav-form" method="post" action="<?= e(app_url('logout')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button class="nav-link" type="submit">Sign out</button>
            </form>
        <?php else: ?>
            <a href="<?= e(app_url('login')) ?>">Sign in</a>
            <a class="nav-cta" href="<?= e(app_url('register')) ?>">Get started</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <div class="container">
        <?php foreach (['success', 'error'] as $flashType): ?>
            <?php if ($message = flash($flashType)): ?>
                <div class="alert alert-<?= e($flashType) ?>" role="status"><?= e($message) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php require $viewFile; ?>
    </div>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <span>© <?= date('Y') ?> Tutorly</span>
        <span>Learn something new, one session at a time.</span>
    </div>
</footer>
</body>
</html>
