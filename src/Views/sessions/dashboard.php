<section class="page-heading dashboard-heading">
    <p class="eyebrow">STUDENT DASHBOARD</p>
    <h1>Welcome back, <?= e($profile['full_name']) ?>.</h1>
    <p>See what is next and keep your learning moving forward.</p>
</section>

<section class="student-stats" aria-label="Learning summary">
    <article class="panel stat-card">
        <span class="stat-icon">◷</span>
        <div>
            <strong><?= count($upcoming) ?></strong>
            <span>Upcoming</span>
        </div>
    </article>
    <article class="panel stat-card">
        <span class="stat-icon">✓</span>
        <div>
            <strong><?= $completedCount ?></strong>
            <span>Completed</span>
        </div>
    </article>
    <article class="panel stat-card">
        <span class="stat-icon">$</span>
        <div>
            <strong><?= $paidCount ?></strong>
            <span>Paid sessions</span>
        </div>
    </article>
</section>

<section class="dashboard-grid">
    <div class="panel dashboard-main">
        <div class="dashboard-section-heading">
            <div>
                <p class="eyebrow">COMING UP</p>
                <h2>Upcoming sessions</h2>
            </div>
            <a class="text-link" href="<?= e(app_url('sessions')) ?>">View all →</a>
        </div>

        <?php if (!$upcoming): ?>
            <div class="dashboard-empty">
                <span class="empty-icon">✳</span>
                <h3>No upcoming sessions</h3>
                <p>Find a tutor and book your next lesson.</p>
                <a class="button button-primary" href="<?= e(app_url('tutors')) ?>">Find a tutor</a>
            </div>
        <?php else: ?>
            <div class="dashboard-session-list">
                <?php foreach (array_slice($upcoming, 0, 4) as $session): ?>
                    <article class="dashboard-session">
                        <div class="session-date">
                            <span><?= e(date('M', strtotime($session['session_date']))) ?></span>
                            <strong><?= e(date('d', strtotime($session['session_date']))) ?></strong>
                        </div>
                        <div class="dashboard-session-info">
                            <p class="card-label"><?= e(date('l · g:i A', strtotime($session['session_date']))) ?></p>
                            <h3><?= e($session['subject']) ?></h3>
                            <p>with <?= e($session['tutor_name']) ?> · <?= e($session['duration']) ?> min</p>
                        </div>
                        <span class="badge badge-<?= e($session['status']) ?>"><?= e(ucfirst($session['status'])) ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="dashboard-aside">
        <article class="panel student-profile-card">
            <p class="eyebrow">MY PROFILE</p>
            <div class="student-avatar"><?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?></div>
            <h2><?= e($profile['full_name']) ?></h2>
            <p><?= e($profile['level']) ?></p>
        </article>
        <article class="panel dashboard-action-card">
            <p class="eyebrow">NEXT STEP</p>
            <h2>Ready to learn?</h2>
            <p>Browse available tutors and book a personalized session.</p>
            <a class="button button-primary button-wide" href="<?= e(app_url('sessions/create')) ?>">Book a session</a>
        </article>
    </aside>
</section>
