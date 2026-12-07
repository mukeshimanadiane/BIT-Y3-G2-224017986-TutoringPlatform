USE tutoring_platform;

INSERT INTO subjects (name) VALUES
    ('General Tutoring'),
    ('Mathematics'),
    ('English'),
    ('Physics'),
    ('Chemistry'),
    ('Biology'),
    ('Computer Science');

-- Demo account passwords are "password" (replace these accounts for real use).
INSERT INTO users (username, email, password_hash, role) VALUES
    ('demo_tutor', 'tutor@example.com', '$2y$10$S5DS.Po1/cihfX7cpEaP8.ojeQrGMCC.vLqEMcwGzOsHl.XvCqn2i', 'tutor'),
    ('demo_student', 'student@example.com', '$2y$10$S5DS.Po1/cihfX7cpEaP8.ojeQrGMCC.vLqEMcwGzOsHl.XvCqn2i', 'student');

INSERT INTO tutors (user_id, full_name, hourly_rate)
SELECT user_id, 'Alex Morgan', 30.00 FROM users WHERE username = 'demo_tutor';

INSERT INTO students (user_id, full_name, level)
SELECT user_id, 'Jamie Taylor', 'High school' FROM users WHERE username = 'demo_student';

INSERT INTO tutor_subjects (tutor_id, subject_id)
SELECT t.tutor_id, s.subject_id
FROM tutors t
CROSS JOIN subjects s
WHERE t.full_name = 'Alex Morgan'
  AND s.name IN ('Mathematics', 'Physics');
