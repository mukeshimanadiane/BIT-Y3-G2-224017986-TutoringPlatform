<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Session
{
    public function __construct(private PDO $pdo)
    {
    }

    public function forUser(array $user): array
    {
        $isTutor = $user['role'] === 'tutor';
        $userField = $isTutor ? 't.user_id' : 'st.user_id';
        $statement = $this->pdo->prepare(
            "SELECT ts.session_id, ts.subject_id, ts.session_date, ts.duration, ts.amount, ts.status,
                    ts.payment_status, sub.name AS subject,
                    t.tutor_id, t.full_name AS tutor_name, t.hourly_rate, tu.email AS tutor_email,
                    st.student_id, st.full_name AS student_name
             FROM tutoring_sessions ts
             JOIN tutors t ON t.tutor_id = ts.tutor_id
             JOIN users tu ON tu.user_id = t.user_id
             JOIN students st ON st.student_id = ts.student_id
             JOIN subjects sub ON sub.subject_id = ts.subject_id
             WHERE {$userField} = :user_id
             ORDER BY ts.session_date DESC"
        );
        $statement->execute(['user_id' => (int) $user['user_id']]);
        return $statement->fetchAll();
    }

    public function findOwned(int $sessionId, array $user): ?array
    {
        $column = $user['role'] === 'tutor' ? 't.user_id' : 'st.user_id';
        $statement = $this->pdo->prepare(
            "SELECT ts.*, t.hourly_rate, t.user_id AS tutor_user_id, st.user_id AS student_user_id
             FROM tutoring_sessions ts
             JOIN tutors t ON t.tutor_id = ts.tutor_id
             JOIN students st ON st.student_id = ts.student_id
             WHERE ts.session_id = :session_id AND {$column} = :user_id"
        );
        $statement->execute([
            'session_id' => $sessionId,
            'user_id' => (int) $user['user_id'],
        ]);
        $session = $statement->fetch();
        return $session ?: null;
    }

    public function create(array $student, int $tutorId, int $subjectId, string $date, int $duration): void
    {
        $this->pdo->beginTransaction();
        try {
            $tutorQuery = $this->pdo->prepare(
                'SELECT hourly_rate FROM tutors WHERE tutor_id = :tutor_id FOR UPDATE'
            );
            $tutorQuery->execute(['tutor_id' => $tutorId]);
            $hourlyRate = $tutorQuery->fetchColumn();
            if ($hourlyRate === false) {
                throw new \DomainException('That tutor is no longer available.');
            }

            $subjectQuery = $this->pdo->prepare(
                'SELECT COUNT(*) FROM tutor_subjects
                 WHERE tutor_id = :tutor_id AND subject_id = :subject_id'
            );
            $subjectQuery->execute(['tutor_id' => $tutorId, 'subject_id' => $subjectId]);
            if ((int) $subjectQuery->fetchColumn() !== 1) {
                throw new \DomainException('That tutor does not offer the selected subject.');
            }

            $studentQuery = $this->pdo->prepare(
                'SELECT student_id FROM students WHERE user_id = :user_id FOR UPDATE'
            );
            $studentQuery->execute(['user_id' => (int) $student['user_id']]);
            $studentId = $studentQuery->fetchColumn();
            if ($studentId === false) {
                throw new \DomainException('Complete your student profile before booking a session.');
            }
            $this->assertAvailable($tutorId, null, (int) $studentId, $date, $duration);

            $insert = $this->pdo->prepare(
                "INSERT INTO tutoring_sessions
                    (tutor_id, student_id, subject_id, session_date, duration, amount)
                 VALUES (:tutor_id, :student_id, :subject_id, :session_date, :duration, :amount)"
            );
            $insert->execute([
                'tutor_id' => $tutorId,
                'student_id' => (int) $studentId,
                'subject_id' => $subjectId,
                'session_date' => $date,
                'duration' => $duration,
                'amount' => round((float) $hourlyRate * $duration / 60, 2),
            ]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function update(int $sessionId, array $user, int $subjectId, string $date, int $duration): void
    {
        $session = $this->findOwned($sessionId, $user);
        if (!$session || $user['role'] !== 'student') {
            throw new \DomainException('Session not found or you cannot edit it.');
        }
        if ($session['status'] !== 'pending' || $session['payment_status'] !== 'unpaid') {
            throw new \DomainException('Only pending, unpaid sessions can be edited.');
        }
        $this->assertAvailable(
            (int) $session['tutor_id'],
            $sessionId,
            (int) $session['student_id'],
            $date,
            $duration
        );

        $subjectQuery = $this->pdo->prepare(
            'SELECT COUNT(*) FROM tutor_subjects WHERE tutor_id = :tutor_id AND subject_id = :subject_id'
        );
        $subjectQuery->execute([
            'tutor_id' => (int) $session['tutor_id'],
            'subject_id' => $subjectId,
        ]);
        if ((int) $subjectQuery->fetchColumn() !== 1) {
            throw new \DomainException('That tutor does not offer the selected subject.');
        }

        $update = $this->pdo->prepare(
            'UPDATE tutoring_sessions
             SET subject_id = :subject_id, session_date = :session_date, duration = :duration,
                 amount = :amount
             WHERE session_id = :session_id'
        );
        $update->execute([
            'subject_id' => $subjectId,
            'session_date' => $date,
            'duration' => $duration,
            'amount' => round((float) $session['hourly_rate'] * $duration / 60, 2),
            'session_id' => $sessionId,
        ]);
    }

    public function cancel(int $sessionId, array $user): void
    {
        $session = $this->findOwned($sessionId, $user);
        if (!$session || $user['role'] !== 'student') {
            throw new \DomainException('Session not found.');
        }
        if ($session['status'] !== 'pending' || $session['payment_status'] !== 'unpaid') {
            throw new \DomainException('Only pending, unpaid sessions can be cancelled.');
        }
        $statement = $this->pdo->prepare(
            "UPDATE tutoring_sessions SET status = 'cancelled' WHERE session_id = :session_id"
        );
        $statement->execute(['session_id' => $sessionId]);
    }

    public function markPaid(int $sessionId, array $user): void
    {
        $session = $this->findOwned($sessionId, $user);
        if (!$session || $user['role'] !== 'student') {
            throw new \DomainException('Session not found or payment is not available.');
        }
        if ($session['status'] !== 'pending' || $session['payment_status'] !== 'unpaid') {
            throw new \DomainException('This session cannot be paid.');
        }
        $statement = $this->pdo->prepare(
            "UPDATE tutoring_sessions SET payment_status = 'paid' WHERE session_id = :session_id"
        );
        $statement->execute(['session_id' => $sessionId]);
    }

    public function setStatus(int $sessionId, array $user, string $status): void
    {
        $session = $this->findOwned($sessionId, $user);
        if (!$session || $user['role'] !== 'tutor') {
            throw new \DomainException('Session not found or you cannot change its status.');
        }
        $allowed = ['confirmed', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new \DomainException('Invalid session status.');
        }
        $validTransition = ($session['status'] === 'pending' && in_array($status, ['confirmed', 'cancelled'], true))
            || ($session['status'] === 'confirmed' && in_array($status, ['completed', 'cancelled'], true));
        if (!$validTransition) {
            throw new \DomainException('This session can no longer be changed.');
        }
        $statement = $this->pdo->prepare(
            'UPDATE tutoring_sessions SET status = :status WHERE session_id = :session_id'
        );
        $statement->execute(['status' => $status, 'session_id' => $sessionId]);
    }

    private function assertAvailable(
        int $tutorId,
        ?int $excludeSessionId,
        int $studentId,
        string $date,
        int $duration
    ): void
    {
        $start = new \DateTimeImmutable($date);
        $end = $start->modify('+' . $duration . ' minutes');
        $sql = "SELECT COUNT(*) FROM tutoring_sessions
                WHERE (tutor_id = :tutor_id OR student_id = :student_id)
                  AND status IN ('pending', 'confirmed')
                  AND session_date < :new_end
                  AND DATE_ADD(session_date, INTERVAL duration MINUTE) > :new_start";
        $parameters = [
            'tutor_id' => $tutorId,
            'student_id' => $studentId,
            'new_end' => $end->format('Y-m-d H:i:s'),
            'new_start' => $start->format('Y-m-d H:i:s'),
        ];
        if ($excludeSessionId !== null) {
            $sql .= ' AND session_id != :session_id';
            $parameters['session_id'] = $excludeSessionId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        if ((int) $statement->fetchColumn() > 0) {
            throw new \DomainException('The tutor or student already has a session at that time.');
        }
    }
}
