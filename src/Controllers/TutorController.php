<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Tutor;
use PDO;

final class TutorController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        if (strlen($search) > 80) {
            $search = substr($search, 0, 80);
        }
        render('tutors/index', [
            'title' => 'Find a tutor',
            'tutors' => (new Tutor($this->pdo))->all($search),
            'search' => $search,
        ]);
    }

    public function search(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $search = trim((string) ($_GET['q'] ?? ''));
        if (strlen($search) > 80) {
            http_response_code(422);
            echo json_encode(['error' => 'Search must be 80 characters or fewer.']);
            return;
        }
        echo json_encode((new Tutor($this->pdo))->all($search), JSON_THROW_ON_ERROR);
    }

    public function profile(): void
    {
        $user = require_user('tutor');
        $model = new Tutor($this->pdo);
        $profile = $model->findByUser((int) $user['user_id']);
        $errors = [];
        $values = $profile ?: [
            'full_name' => '',
            'hourly_rate' => '25.00',
            'subject_ids' => [],
        ];

        if (request_is_post()) {
            verify_csrf();
            $values['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
            $rate = trim((string) ($_POST['hourly_rate'] ?? ''));
            $values['hourly_rate'] = $rate;
            $submitted = $_POST['subjects'] ?? [];
            $values['subject_ids'] = is_array($submitted)
                ? array_values(array_unique(array_filter(array_map('intval', $submitted), static fn (int $id): bool => $id > 0)))
                : [];
            if ($values['full_name'] === '' || strlen($values['full_name']) > 120) {
                $errors[] = 'Enter your name (up to 120 characters).';
            }
            if (!is_numeric($rate) || (float) $rate <= 0 || (float) $rate > 10000) {
                $errors[] = 'Hourly rate must be greater than 0 and no more than 10,000.';
            }
            $validSubjectIds = array_map('intval', array_column($model->subjects(), 'subject_id'));
            if (!$values['subject_ids'] || array_diff($values['subject_ids'], $validSubjectIds)) {
                $errors[] = 'Select at least one valid subject.';
            }
            if (!$errors) {
                $model->save(
                    (int) $user['user_id'],
                    $values['full_name'],
                    round((float) $rate, 2),
                    $values['subject_ids']
                );
                flash('success', 'Tutor profile saved.');
                redirect('/profile');
            }
        }

        render('tutors/profile', [
            'title' => 'Tutor profile',
            'profile' => $profile,
            'values' => $values,
            'subjects' => $model->subjects(),
            'errors' => $errors,
            'hasSessions' => $profile
                ? $this->hasSessions((int) $profile['tutor_id'])
                : false,
        ]);
    }

    public function delete(): void
    {
        $user = require_user('tutor');
        if (!request_is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        if (!(new Tutor($this->pdo))->delete((int) $user['user_id'])) {
            flash('error', 'Profile cannot be removed while it has active sessions, or it no longer exists.');
        } else {
            flash('success', 'Tutor profile removed. Your login account is still active.');
        }
        redirect('/profile');
    }

    private function hasSessions(int $tutorId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM tutoring_sessions WHERE tutor_id = :tutor_id'
        );
        $statement->execute(['tutor_id' => $tutorId]);
        return (int) $statement->fetchColumn() > 0;
    }
}
