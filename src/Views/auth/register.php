<section class="form-page">
    <div class="form-intro">
        <p class="eyebrow">YOUR NEXT CHAPTER</p>
        <h1>Make learning<br><span>personal.</span></h1>
        <p>Join a community of curious students and inspiring tutors.</p>
    </div>
    <form class="panel form-panel" method="post" action="<?= e(app_url('register')) ?>">
        <h2>Create your account</h2>
        <p class="form-subtitle">It only takes a moment to get started.</p>
        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="role">I want to</label>
        <select id="role" name="role" required>
            <option value="student" <?= $values['role'] === 'student' ? 'selected' : '' ?>>Learn as a student</option>
            <option value="tutor" <?= $values['role'] === 'tutor' ? 'selected' : '' ?>>Teach as a tutor</option>
        </select>
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" maxlength="120" value="<?= e($values['full_name']) ?>" required autocomplete="name">
        <label for="username">Username</label>
        <input id="username" name="username" maxlength="50" pattern="[A-Za-z0-9_]{3,50}"
               value="<?= e($values['username']) ?>" required autocomplete="username">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" maxlength="190" value="<?= e($values['email']) ?>" required autocomplete="email">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" minlength="8" maxlength="200" required autocomplete="new-password">
        <button class="button button-primary button-wide" type="submit">Create account</button>
        <p class="form-footnote">Already have an account? <a href="<?= e(app_url('login')) ?>">Sign in</a></p>
    </form>
</section>
