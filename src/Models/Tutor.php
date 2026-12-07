<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Tutor
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(string $search = ''): array
    {
        $sql = 'SELECT t.tutor_id, t.user_id, t.full_name, t.hourly_rate,
                       GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ", ") AS subjects,
                       GROUP_CONCAT(s.subject_id ORDER BY s.name SEPARATOR ",") AS subject_ids
                FROM tutors t
                JOIN users u ON u.user_id = t.user_id
                LEFT JOIN tutor_subjects ts ON ts.tutor_id = t.tutor_id
                LEFT JOIN subjects s ON s.subject_id = ts.subject_id';
        $parameters = [];
        if ($search !== '') {
            $sql .= ' WHERE t.full_name LIKE :name
                      OR EXISTS (
                          SELECT 1 FROM tutor_subjects filter_ts
                          JOIN subjects filter_s ON filter_s.subject_id = filter_ts.subject_id
                          WHERE filter_ts.tutor_id = t.tutor_id AND filter_s.name LIKE :subject
                      )';
            $parameters = ['name' => '%' . $search . '%', 'subject' => '%' . $search . '%'];
        }
        $sql .= ' GROUP BY t.tutor_id ORDER BY t.full_name';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function findByUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT tutor_id, user_id, full_name, hourly_rate FROM tutors WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $tutor = $statement->fetch();
        if (!$tutor) {
            return null;
        }
        $tutor['subject_ids'] = $this->subjectIds((int) $tutor['tutor_id']);
        return $tutor;
    }

    public function subjectIds(int $tutorId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT subject_id FROM tutor_subjects WHERE tutor_id = :tutor_id'
        );
        $statement->execute(['tutor_id' => $tutorId]);
        return array_map('intval', array_column($statement->fetchAll(), 'subject_id'));
    }

    public function subjects(): array
    {
        return $this->pdo->query('SELECT subject_id, name FROM subjects ORDER BY name')->fetchAll();
    }

    public function save(int $userId, string $fullName, float $hourlyRate, array $subjectIds): void
    {
        $this->pdo->beginTransaction();
        try {
            $existing = $this->findByUser($userId);
            if ($existing) {
                $tutorId = (int) $existing['tutor_id'];
                $statement = $this->pdo->prepare(
                    'UPDATE tutors SET full_name = :full_name, hourly_rate = :hourly_rate
                     WHERE tutor_id = :tutor_id AND user_id = :user_id'
                );
                $statement->execute([
                    'full_name' => $fullName,
                    'hourly_rate' => $hourlyRate,
                    'tutor_id' => $tutorId,
                    'user_id' => $userId,
                ]);
                $delete = $this->pdo->prepare('DELETE FROM tutor_subjects WHERE tutor_id = :tutor_id');
                $delete->execute(['tutor_id' => $tutorId]);
            } else {
                $statement = $this->pdo->prepare(
                    'INSERT INTO tutors (user_id, full_name, hourly_rate)
                     VALUES (:user_id, :full_name, :hourly_rate)'
                );
                $statement->execute([
                    'user_id' => $userId,
                    'full_name' => $fullName,
                    'hourly_rate' => $hourlyRate,
                ]);
                $tutorId = (int) $this->pdo->lastInsertId();
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO tutor_subjects (tutor_id, subject_id) VALUES (:tutor_id, :subject_id)'
            );
            foreach ($subjectIds as $subjectId) {
                $insert->execute(['tutor_id' => $tutorId, 'subject_id' => $subjectId]);
            }
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(int $userId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT tutor_id FROM tutors WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $tutorId = $statement->fetchColumn();
        if ($tutorId === false) {
            return false;
        }
        $check = $this->pdo->prepare(
            'SELECT COUNT(*) FROM tutoring_sessions WHERE tutor_id = :tutor_id'
        );
        $check->execute(['tutor_id' => $tutorId]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $delete = $this->pdo->prepare('DELETE FROM tutors WHERE tutor_id = :tutor_id');
        $delete->execute(['tutor_id' => $tutorId]);
        return true;
    }
}
