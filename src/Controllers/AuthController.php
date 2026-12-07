<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use PDO;
use Throwable;

final class AuthController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function register(): void
    {
        $errors = [];
        $values = [
            'username' => '',
            'email' => '',
            'full_name' => '',
            'role' => 'student',
        ];

        if (request_is_post()) {
            verify_csrf();
            foreach ($values as $key => $_) {
                $values[$key] = trim((string) ($_POST[$key] ?? ''));
            }
            $password = (string) ($_POST['password'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $values['username'])) {
                $errors[] = 'Username must be 3–50 characters and use letters, numbers, or underscores.';
            }
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190) {
                $errors[] = 'Enter a valid email address.';
            }
            if ($values['full_name'] === '' || strlen($values['full_name']) > 120) {
                $errors[] = 'Enter your name (up to 120 characters).';
            }
            if (!in_array($values['role'], ['student', 'tutor'], true)) {
                $errors[] = 'Choose a valid account type.';
            }
            if (strlen($password) < 8 || strlen($password) > 200) {
                $errors[] = 'Password must be between 8 and 200 characters.';
            }

            if (!$errors) {
                try {
                    $this->pdo->beginTransaction();
                    $userId = (new User($this->pdo))->create([
                        'username' => $values['username'],
                        'email' => $values['email'],
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => $values['role'],
                    ]);
                    if ($values['role'] === 'student') {
                        $statement = $this->pdo->prepare(
                            'INSERT INTO students (user_id, full_name, level)
                             VALUES (:user_id, :full_name, :level)'
                        );
                        $statement->execute([
                            'user_id' => $userId,
                            'full_name' => $values['full_name'],
                            'level' => 'Not specified',
                        ]);
                    } else {
                        $statement = $this->pdo->prepare(
                            'INSERT INTO tutors (user_id, full_name, hourly_rate)
                             VALUES (:user_id, :full_name, :hourly_rate)'
                        );
                        $statement->execute([
                            'user_id' => $userId,
                            'full_name' => $values['full_name'],
                            'hourly_rate' => 25.00,
                        ]);
                        $tutorId = (int) $this->pdo->lastInsertId();
                        $subject = $this->pdo->prepare(
                            'SELECT subject_id FROM subjects WHERE name = :name'
                        );
                        $subject->execute(['name' => 'General Tutoring']);
                        $subjectId = $subject->fetchColumn();
                        if ($subjectId !== false) {
                            $assignment = $this->pdo->prepare(
                                'INSERT INTO tutor_subjects (tutor_id, subject_id)
                                 VALUES (:tutor_id, :subject_id)'
                            );
                            $assignment->execute([
                                'tutor_id' => $tutorId,
                                'subject_id' => (int) $subjectId,
                            ]);
                        }
                    }
                    $this->pdo->commit();
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'user_id' => $userId,
                        'username' => $values['username'],
                        'email' => $values['email'],
                        'role' => $values['role'],
                    ];
                    flash('success', $values['role'] === 'tutor'
                        ? 'Account created. Add your subjects and hourly rate to complete your tutor profile.'
                        : 'Account created. You can now browse and book tutors.');
                    redirect($values['role'] === 'tutor' ? '/profile' : '/student');
                } catch (Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    if ($exception instanceof \PDOException && $exception->getCode() === '23000') {
                        $errors[] = 'That username or email is already registered.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }

        render('auth/register', [
            'title' => 'Create account',
            'errors' => $errors,
            'values' => $values,
        ]);
    }

    public function login(): void
    {
        $errors = [];
        $email = '';
        if (request_is_post()) {
            verify_csrf();
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $user = (new User($this->pdo))->findByEmail($email);
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                unset($user['password_hash']);
                $_SESSION['user'] = $user;
                flash('success', 'Welcome back, ' . $user['username'] . '.');
                redirect($user['role'] === 'student' ? '/student' : ($user['role'] === 'tutor' ? '/profile' : '/tutors'));
            }
            $errors[] = 'The email or password was incorrect.';
        }

        render('auth/login', [
            'title' => 'Sign in',
            'errors' => $errors,
            'email' => $email,
        ]);
    }

    public function logout(): void
    {
        if (!request_is_post()) {
            http_response_code(405);
            exit('Method not allowed.');
        }
        verify_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('/login');
    }
}
