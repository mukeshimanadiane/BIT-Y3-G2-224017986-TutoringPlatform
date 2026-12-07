<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">PERSONALIZED LEARNING STARTS HERE</p>
        <h1>Find the right tutor.<br><span>Find your momentum.</span></h1>
        <p class="hero-description">Expert guidance, built around your goals. Meet a tutor who makes your next step feel possible.</p>
        <form class="search-form" method="get" action="<?= e(app_url('tutors')) ?>" role="search">
            <label class="sr-only" for="tutor-search">Search tutors or subjects</label>
            <span class="search-icon" aria-hidden="true">⌕</span>
            <input id="tutor-search" type="search" name="q" value="<?= e($search) ?>"
                   placeholder="Try “math” or a tutor's name" maxlength="80"
                   data-tutor-search aria-controls="tutor-results" autocomplete="off">
            <button type="submit">Search</button>
        </form>
        <p class="search-hint">Explore tutors by name or subject</p>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="art-card art-card-back"><span>✦</span><strong>Small steps.<br>Big progress.</strong><i>01 / 03</i></div>
        <div class="art-card art-card-front"><span class="art-sun">✳</span><strong>Make room<br>to grow.</strong><i>YOUR NEXT CHAPTER</i></div>
        <span class="art-dot art-dot-one"></span><span class="art-dot art-dot-two"></span>
    </div>
</section>

<section class="tutor-section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">A GREAT PLACE TO BEGIN</p>
            <h2>Meet your tutors</h2>
        </div>
        <span class="result-count" data-result-count><?= count($tutors) ?> <?= count($tutors) === 1 ? 'tutor' : 'tutors' ?></span>
    </div>
    <div id="tutor-results" class="tutor-grid" aria-live="polite" data-user-role="<?= e(current_user()['role'] ?? '') ?>">
        <?php foreach ($tutors as $tutor): ?>
            <article class="tutor-card" data-tutor-card>
                <div class="avatar"><?= e(strtoupper(substr($tutor['full_name'], 0, 1))) ?></div>
                <div class="tutor-card-body">
                    <p class="card-label">YOUR POTENTIAL GUIDE</p>
                    <h3><?= e($tutor['full_name']) ?></h3>
                    <p class="subject-list"><?= e($tutor['subjects'] ?: 'Subjects coming soon') ?></p>
                    <div class="card-bottom">
                        <span class="rate">$<?= e(number_format((float) $tutor['hourly_rate'], 2)) ?><small> / hour</small></span>
                        <?php if (current_user() && current_user()['role'] === 'student'): ?>
                            <a class="text-link" href="<?= e(app_url('sessions/create')) ?>?tutor=<?= e($tutor['tutor_id']) ?>">Book a session <span aria-hidden="true">→</span></a>
                        <?php elseif (!current_user()): ?>
                            <a class="text-link" href="<?= e(app_url('login')) ?>">Sign in to book <span aria-hidden="true">→</span></a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$tutors): ?>
            <p class="empty-state" data-empty-state>No tutors found yet. Try another search, or check back soon.</p>
        <?php endif; ?>
    </div>
</section>
