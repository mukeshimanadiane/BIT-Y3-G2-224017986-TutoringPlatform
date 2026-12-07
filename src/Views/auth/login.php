<section class="form-page">
    <div class="form-intro">
        <p class="eyebrow">WELCOME BACK</p>
        <h1>Good to see you<br><span>again.</span></h1>
        <p>Pick up where you left off and keep your learning moving forward.</p>
    </div>
    <form class="panel form-panel" method="post" action="<?= e(app_url('login')) ?>">
        <h2>Sign in</h2>
        <p class="form-subtitle">Enter your account details below.</p>
        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" required autocomplete="email">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button class="button button-primary button-wide" type="submit">Sign in</button>
        <p class="form-footnote">New to Tutorly? <a href="<?= e(app_url('register')) ?>">Create an account</a></p>
    </form>
</section>
