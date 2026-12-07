<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Session as SessionModel;
use App\Models\Tutor;
use PDO;

final class SessionController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function dashboard(): void
    {
        $user = require_user('student');
        $sessions = (new SessionModel($this->pdo))->forUser($user);
        $now = new \DateTimeImmutable();

        $upcoming = array_values(array_filter(
            $sessions,
            static fn (array $session): bool =>
                in_array($session['status'], ['pending', 'confirmed'], true)
                && new \DateTimeImmutable($session['session_date']) >= $now
        ));
        $completed = count(array_filter(
            $sessions,
            static fn (array $session): bool => $session['status'] === 'completed'
        ));
        $paid = count(array_filter(
            $sessions,
            static fn (array $session): bool => $session['payment_status'] === 'paid'
        ));

        $statement = $this->pdo->prepare(
            'SELECT full_name, level FROM students WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => (int) $user['user_id']]);
        $profile = $statement->fetch() ?: ['full_name' => $user['username'], 'level' => 'Not specified'];

        render('sessions/dashboard', [
            'title' => 'Student dashboard',
            'user' => $user,
            'profile' => $profile,
            'upcoming' => $upcoming,
            'sessionCount' => count($sessions),
            'completedCount' => $completed,
            'paidCount' => $paid,
        ]);
    }

    public function index(): void
    {
        $user = require_user();
        render('sessions/index', [
            'title' => 'My sessions',
            'sessions' => (new SessionModel($this->pdo))->forUser($user),
            'user' => $user,
        ]);
    }

    public function create(): void
    {
        $user = require_user('student');
        $tutors = (new Tutor($this->pdo))->all();
        $errors = [];
        $values = [
            'tutor_id' => (string) ($_GET['tutor'] ?? ''),
            'subject_id' => '',
            'session_date' => '',
            'duration' => '60',
        ];

        if (request_is_post()) {
            verify_csrf();
            $values = [
                'tutor_id' => trim((string) ($_POST['tutor_id'] ?? '')),
                'subject_id' => trim((string) ($_POST['subject_id'] ?? '')),
                'session_date' => trim((string) ($_POST['session_date'] ?? '')),
                'duration' => trim((string) ($_POST['duration'] ?? '')),
            ];
            [$date, $duration, $tutorId, $subjectId, $errors] = $this->validateBooking($values);
            if (!$errors) {
                try {
                    (new SessionModel($this->pdo))->create($user, $tutorId, $subjectId, $date, $duration);
                    flash('success', 'Session booked. Complete payment from My sessions.');
                    redirect('/sessions');
                } catch (\DomainException $exception) {
                    $errors[] = $exception->getMessage();
                }
            }
        }

        render('sessions/create', [
            'title' => 'Book a session',
            'tutors' => $tutors,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    public function update(): void
    {
        $user = require_user('student');
        if (!request_is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        $values = [
            'tutor_id' => trim((string) ($_POST['tutor_id'] ?? '')),
            'subject_id' => trim((string) ($_POST['subject_id'] ?? '')),
            'session_date' => trim((string) ($_POST['session_date'] ?? '')),
            'duration' => trim((string) ($_POST['duration'] ?? '')),
        ];
        [$date, $duration, , $subjectId, $errors] = $this->validateBooking($values);
        if (!$sessionId) {
            $errors[] = 'Invalid session.';
        }
        if (!$errors) {
            try {
                (new SessionModel($this->pdo))->update((int) $sessionId, $user, $subjectId, $date, $duration);
                flash('success', 'Session updated.');
                redirect('/sessions');
            } catch (\DomainException $exception) {
                $errors[] = $exception->getMessage();
            }
        }
        flash('error', implode(' ', $errors));
        redirect('/sessions');
    }

    public function delete(): void
    {
        $user = require_user();
        if (!request_is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$sessionId) {
            flash('error', 'Invalid session.');
            redirect('/sessions');
        }
        try {
            (new SessionModel($this->pdo))->cancel((int) $sessionId, $user);
            flash('success', 'Session cancelled.');
        } catch (\DomainException $exception) {
            flash('error', $exception->getMessage());
        }
        redirect('/sessions');
    }

    public function pay(): void
    {
        $user = require_user('student');
        if (!request_is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if (!$sessionId) {
                throw new \DomainException('Invalid session.');
            }
            (new SessionModel($this->pdo))->markPaid((int) $sessionId, $user);
            flash('success', 'Demo payment recorded. No real payment was processed.');
        } catch (\DomainException $exception) {
            flash('error', $exception->getMessage());
        }
        redirect('/sessions');
    }

    public function updateStatus(): void
    {
        $user = require_user('tutor');
        if (!request_is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        $status = trim((string) ($_POST['status'] ?? ''));
        try {
            if (!$sessionId) {
                throw new \DomainException('Invalid session.');
            }
            (new SessionModel($this->pdo))->setStatus((int) $sessionId, $user, $status);
            flash('success', 'Session status updated.');
        } catch (\DomainException $exception) {
            flash('error', $exception->getMessage());
        }
        redirect('/sessions');
    }

    private function validateBooking(array $values): array
    {
        $errors = [];
        $tutorId = filter_var($values['tutor_id'], FILTER_VALIDATE_INT);
        $subjectId = filter_var($values['subject_id'], FILTER_VALIDATE_INT);
        $duration = filter_var($values['duration'], FILTER_VALIDATE_INT);
        $dateInput = $values['session_date'];
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $dateInput);
        $dateErrors = \DateTimeImmutable::getLastErrors();
        if (!$tutorId || !$subjectId) {
            $errors[] = 'Choose a tutor and one of their subjects.';
        }
        if (!$duration || $duration < 30 || $duration > 180 || $duration % 30 !== 0) {
            $errors[] = 'Duration must be 30, 60, 90, 120, 150, or 180 minutes.';
        }
        if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
            || $date->format('Y-m-d\TH:i') !== $dateInput
        ) {
            $errors[] = 'Enter a valid session date and time.';
        } elseif ($date <= new \DateTimeImmutable()) {
            $errors[] = 'Session must be scheduled in the future.';
        }
        return [
            $date ? $date->format('Y-m-d H:i:s') : '',
            (int) $duration,
            (int) $tutorId,
            (int) $subjectId,
            $errors,
        ];
    }
}
