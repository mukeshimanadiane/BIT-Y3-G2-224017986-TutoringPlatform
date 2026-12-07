<section class="page-heading">
    <p class="eyebrow"><?= $user['role'] === 'tutor' ? 'YOUR TEACHING SCHEDULE' : 'YOUR LEARNING JOURNEY' ?></p>
    <h1>My sessions</h1>
    <p><?= $user['role'] === 'tutor' ? 'Review bookings and keep students up to date.' : 'Manage bookings and keep your learning on track.' ?></p>
    <?php if ($user['role'] === 'student'): ?>
        <a class="button button-primary" href="<?= e(app_url('tutors')) ?>">Find a tutor</a>
    <?php endif; ?>
</section>
<?php if (!$sessions): ?>
    <div class="panel empty-panel">
        <span class="empty-icon">✳</span>
        <h2>No sessions yet</h2>
        <p><?= $user['role'] === 'tutor' ? 'When a student books you, the session will appear here.' : 'Your booked sessions will show up here.' ?></p>
        <?php if ($user['role'] === 'student'): ?><a class="text-link" href="<?= e(app_url('tutors')) ?>">Explore tutors →</a><?php endif; ?>
    </div>
<?php else: ?>
    <div class="session-list">
        <?php foreach ($sessions as $session): ?>
            <article class="panel session-card">
                <div class="session-main">
                    <div class="session-date">
                        <span><?= e(date('M', strtotime($session['session_date']))) ?></span>
                        <strong><?= e(date('d', strtotime($session['session_date']))) ?></strong>
                    </div>
                    <div>
                        <p class="card-label"><?= e(date('l, F j · g:i A', strtotime($session['session_date']))) ?></p>
                        <h2><?= e($session['subject']) ?></h2>
                        <p class="session-with"><?= $user['role'] === 'tutor' ? 'Student: ' . e($session['student_name']) : 'Tutor: ' . e($session['tutor_name']) ?></p>
                        <div class="session-badges">
                            <span class="badge badge-<?= e($session['status']) ?>"><?= e(ucfirst($session['status'])) ?></span>
                            <span class="badge badge-<?= e($session['payment_status']) ?>"><?= e(ucfirst($session['payment_status'])) ?></span>
                            <span class="duration-label"><?= e($session['duration']) ?> min</span>
                        </div>
                    </div>
                </div>
                <div class="session-actions">
                    <strong class="session-amount">$<?= e(number_format((float) $session['amount'], 2)) ?></strong>
                    <?php if ($user['role'] === 'student' && $session['status'] === 'pending' && $session['payment_status'] === 'unpaid'): ?>
                        <form method="post" action="<?= e(app_url('sessions/pay')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="session_id" value="<?= e($session['session_id']) ?>">
                            <button class="button button-primary button-small" type="submit">Pay now</button>
                        </form>
                        <details class="edit-session">
                            <summary>Edit booking</summary>
                            <form method="post" action="<?= e(app_url('sessions/update')) ?>" class="inline-edit">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="session_id" value="<?= e($session['session_id']) ?>">
                                <input type="hidden" name="tutor_id" value="<?= e($session['tutor_id']) ?>">
                                <input type="hidden" name="subject_id" value="<?= e($session['subject_id']) ?>">
                                <label>Date and time
                                    <input type="datetime-local" name="session_date" value="<?= e(date('Y-m-d\TH:i', strtotime($session['session_date']))) ?>" required>
                                </label>
                                <label>Duration
                                    <select name="duration">
                                        <?php foreach ([30, 60, 90, 120, 150, 180] as $minutes): ?>
                                            <option value="<?= $minutes ?>" <?= (int) $session['duration'] === $minutes ? 'selected' : '' ?>><?= $minutes ?> minutes</option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <button class="button button-secondary button-small" type="submit">Save changes</button>
                            </form>
                        </details>
                        <form method="post" action="<?= e(app_url('sessions/delete')) ?>" data-confirm="Cancel this session?">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="session_id" value="<?= e($session['session_id']) ?>">
                            <button class="text-danger" type="submit">Cancel session</button>
                        </form>
                    <?php elseif ($user['role'] === 'tutor' && in_array($session['status'], ['pending', 'confirmed'], true)): ?>
                        <form method="post" action="<?= e(app_url('sessions/status')) ?>" class="status-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="session_id" value="<?= e($session['session_id']) ?>">
                            <?php if ($session['status'] === 'pending'): ?>
                                <button class="button button-primary button-small" name="status" value="confirmed" type="submit">Confirm</button>
                            <?php else: ?>
                                <button class="button button-secondary button-small" name="status" value="completed" type="submit">Mark complete</button>
                            <?php endif; ?>
                            <button class="text-danger" name="status" value="cancelled" type="submit">Cancel</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
