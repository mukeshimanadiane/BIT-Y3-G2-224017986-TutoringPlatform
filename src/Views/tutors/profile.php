<section class="page-heading">
    <p class="eyebrow">YOUR TEACHING SPACE</p>
    <h1>Build your tutor profile</h1>
    <p>Help students find you by sharing your focus and hourly rate.</p>
</section>
<div class="profile-layout">
    <form class="panel form-panel profile-form" method="post" action="<?= e(app_url('profile')) ?>">
        <h2><?= $profile ? 'Edit your profile' : 'Complete your profile' ?></h2>
        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="full_name">Display name</label>
        <input id="full_name" name="full_name" maxlength="120" value="<?= e($values['full_name']) ?>" required>
        <label for="hourly_rate">Hourly rate (USD)</label>
        <input id="hourly_rate" name="hourly_rate" type="number" min="0.01" max="10000" step="0.01"
               value="<?= e($values['hourly_rate']) ?>" required>
        <fieldset class="subject-options">
            <legend>Subjects you teach</legend>
            <?php foreach ($subjects as $subject): ?>
                <label class="check-option">
                    <input type="checkbox" name="subjects[]" value="<?= e($subject['subject_id']) ?>"
                        <?= in_array((int) $subject['subject_id'], $values['subject_ids'], true) ? 'checked' : '' ?>>
                    <span><?= e($subject['name']) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button class="button button-primary" type="submit">Save profile</button>
    </form>
    <aside class="profile-aside">
        <div class="note-card"><span class="note-icon">✳</span><h3>Be easy to find</h3>
            <p>Choose every subject you teach. Students can search by both your name and your subjects.</p>
        </div>
        <?php if ($profile): ?>
            <div class="panel delete-panel">
                <h3>Remove tutor profile</h3>
                <p>Your login will remain active. A profile with session history can't be removed.</p>
                <form method="post" action="<?= e(app_url('tutor/delete')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="button button-danger" type="submit" <?= $hasSessions ? 'disabled' : '' ?>>Remove profile</button>
                </form>
            </div>
        <?php endif; ?>
    </aside>
</div>
