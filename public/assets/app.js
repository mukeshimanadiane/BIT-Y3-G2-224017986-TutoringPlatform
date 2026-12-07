document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('[data-tutor-search]');
    const results = document.querySelector('#tutor-results');
    const appBase = document.body.dataset.appBase || '/';
    const appUrl = (path) => `${appBase.replace(/\/$/, '')}/${path.replace(/^\/, '')}`;
    let searchTimer;

    if (searchInput && results) {
        searchInput.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(async () => {
                try {
                    const response = await fetch(`${appUrl('api/tutors')}?q=${encodeURIComponent(searchInput.value)}`, {
                        headers: { Accept: 'application/json' }
                    });
                    if (!response.ok) {
                        throw new Error('Tutor search failed.');
                    }
                    const tutors = await response.json();
                    renderTutors(tutors, results, results.dataset.userRole, appBase);
                    const count = document.querySelector('[data-result-count]');
                    if (count) {
                        count.textContent = `${tutors.length} ${tutors.length === 1 ? 'tutor' : 'tutors'}`;
                    }
                } catch (error) {
                    results.replaceChildren();
                    const message = document.createElement('p');
                    message.className = 'empty-state';
                    message.textContent = 'Search is temporarily unavailable. Please try again.';
                    results.append(message);
                }
            }, 180);
        });
    }

    document.querySelectorAll('[data-booking-form]').forEach((form) => {
        const tutorSelect = form.querySelector('[data-booking-tutor]');
        const subjectSelect = form.querySelector('[data-booking-subject]');
        const durationSelect = form.querySelector('[name="duration"]');
        const pricePreview = form.querySelector('[data-booking-price]');

        const updateSubjectsAndPrice = () => {
            const option = tutorSelect.selectedOptions[0];
            const subjectIds = (option?.dataset.subjectIds || '').split(',').map((id) => id.trim()).filter(Boolean);
            const subjectNames = (option?.dataset.subjectNames || '').split(',').map((name) => name.trim()).filter(Boolean);
            const previousValue = subjectSelect.value;
            subjectSelect.replaceChildren(new Option('Choose a subject', ''));
            subjectIds.forEach((id, index) => {
                if (!id) return;
                subjectSelect.add(new Option(subjectNames[index] ?? 'Subject', id));
            });
            if (subjectIds.includes(previousValue)) {
                subjectSelect.value = previousValue;
            } else if (subjectIds.length) {
                subjectSelect.value = subjectIds[0];
            }
            const rate = Number(option?.dataset.rate ?? 0);
            const minutes = Number(durationSelect.value);
            pricePreview.textContent = rate > 0
                ? `Estimated total: $${(rate * minutes / 60).toFixed(2)}`
                : 'Choose a tutor and duration to see your total.';
        };
        tutorSelect.addEventListener('change', updateSubjectsAndPrice);
        durationSelect.addEventListener('change', updateSubjectsAndPrice);
        updateSubjectsAndPrice();
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});

function renderTutors(tutors, container, userRole, appBase) {
    const appUrl = (path) => `${appBase.replace(/\/$/, '')}/${path.replace(/^\/, '')}`;
    container.replaceChildren();
    if (!tutors.length) {
        const empty = document.createElement('p');
        empty.className = 'empty-state';
        empty.textContent = 'No tutors found yet. Try another search, or check back soon.';
        container.append(empty);
        return;
    }

    tutors.forEach((tutor) => {
        const card = document.createElement('article');
        card.className = 'tutor-card';
        const avatar = document.createElement('div');
        avatar.className = 'avatar';
        avatar.textContent = tutor.full_name.slice(0, 1).toUpperCase();
        const body = document.createElement('div');
        body.className = 'tutor-card-body';
        const label = document.createElement('p');
        label.className = 'card-label';
        label.textContent = 'YOUR POTENTIAL GUIDE';
        const name = document.createElement('h3');
        name.textContent = tutor.full_name;
        const subjects = document.createElement('p');
        subjects.className = 'subject-list';
        subjects.textContent = tutor.subjects || 'Subjects coming soon';
        const bottom = document.createElement('div');
        bottom.className = 'card-bottom';
        const rate = document.createElement('span');
        rate.className = 'rate';
        rate.textContent = `$${Number(tutor.hourly_rate).toFixed(2)}`;
        const unit = document.createElement('small');
        unit.textContent = ' / hour';
        rate.append(unit);
        bottom.append(rate);
        if (userRole === 'student' || !userRole) {
            const link = document.createElement('a');
            link.className = 'text-link';
            link.href = userRole === 'student'
                ? `${appUrl('sessions/create')}?tutor=${encodeURIComponent(tutor.tutor_id)}`
                : appUrl('login');
            link.textContent = userRole === 'student' ? 'Book a session →' : 'Sign in to book →';
            bottom.append(link);
        }
        body.append(label, name, subjects, bottom);
        card.append(avatar, body);
        container.append(card);
    });
}
