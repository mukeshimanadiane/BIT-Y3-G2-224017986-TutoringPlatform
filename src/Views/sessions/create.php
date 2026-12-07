<section class="page-heading">
    <p class="eyebrow">MAKE TIME FOR WHAT MATTERS</p>
    <h1>Book a tutoring session</h1>
    <p>Pick a tutor, choose a time, and reserve your place.</p>
</section>
<form class="panel form-panel booking-form" method="post" action="<?= e(app_url('sessions/create')) ?>" data-booking-form>
    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!$tutors): ?>
        <p class="empty-state">There are no tutors to book right now. Please check back later.</p>
    <?php else: ?>
            <?php
            $selectedTutor = null;
            foreach ($tutors as $tutor) {
                if ((string) $tutor['tutor_id'] === (string) $values['tutor_id']) {
                    $selectedTutor = $tutor;
                    break;
                }
            }
            $selectedSubjectIds = $selectedTutor ? array_filter(array_map('trim', explode(',', (string) ($selectedTutor['subject_ids'] ?? '')))) : [];
            $selectedSubjectNames = $selectedTutor ? array_filter(array_map('trim', explode(',', (string) ($selectedTutor['subjects'] ?? '')))) : [];
            ?>
        <label for="tutor_id">Choose your tutor</label>
        <select id="tutor_id" name="tutor_id" required data-booking-tutor>
            <option value="">Select a tutor</option>
            <?php foreach ($tutors as $tutor): ?>
                <option value="<?= e($tutor['tutor_id']) ?>"
                        data-subject-ids="<?= e($tutor['subject_ids'] ?? '') ?>"
                        data-subject-names="<?= e($tutor['subjects'] ?? '') ?>"
                        data-rate="<?= e($tutor['hourly_rate']) ?>"
                    <?= (string) $values['tutor_id'] === (string) $tutor['tutor_id'] ? 'selected' : '' ?>>
                    <?= e($tutor['full_name']) ?> — $<?= e(number_format((float) $tutor['hourly_rate'], 2)) ?>/hour
                </option>
            <?php endforeach; ?>
        </select>
        <label for="subject_id">Subject</label>
        <select id="subject_id" name="subject_id" required data-booking-subject>
            <?php if (!$selectedTutor): ?>
                <option value="">Choose a tutor first</option>
            <?php else: ?>
                <?php foreach ($selectedSubjectIds as $index => $subjectId): ?>
                    <option value="<?= e($subjectId) ?>" <?= (string) $values['subject_id'] === (string) $subjectId ? 'selected' : '' ?>>
                        <?= e($selectedSubjectNames[$index] ?? 'Subject') ?>
                    </option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <label for="session_date">Date and time</label>
        <input id="session_date" name="session_date" type="datetime-local" value="<?= e($values['session_date']) ?>" required>
        <label for="duration">Duration</label>
        <select id="duration" name="duration" required>
            <?php foreach ([30, 60, 90, 120, 150, 180] as $minutes): ?>
                <option value="<?= $minutes ?>" <?= (string) $values['duration'] === (string) $minutes ? 'selected' : '' ?>>
                    <?= $minutes < 60 ? $minutes . ' minutes' : intdiv($minutes, 60) . ' hr' . ($minutes % 60 ? ' 30 min' : '') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="price-preview" data-booking-price aria-live="polite">Choose a tutor and duration to see your total.</p>
        <button class="button button-primary button-wide" type="submit">Reserve session</button>
    <?php endif; ?>
    <p class="form-footnote"><a href="<?= e(app_url('tutors')) ?>">← Back to tutors</a></p>
</form>
