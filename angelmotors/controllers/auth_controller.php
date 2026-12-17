<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Login and registration logic. Actions call these and decide where to redirect.
 * Each method returns [?array $user, array $errors].
 */

declare(strict_types=1);

final class AuthController
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function login(array $input): array
    {
        $v = new Validator($input);
        $v->required('email', 'Email')->email('email')->required('password', 'Password');
        if ($v->fails()) {
            return [null, $v->errors()];
        }

        $email = strtolower($v->value('email'));
        $password = $v->value('password');
        $throttle = new LoginThrottle($email);

        if ($throttle->isLocked()) {
            $minutes = (int) ceil($throttle->secondsRemaining() / 60);
            return [null, ['email' => "Too many wrong attempts. For your security, login is locked. Try again in {$minutes} minute" . ($minutes === 1 ? '' : 's') . '.']];
        }

        $user = $this->users->findByEmail($email);

        // Verify against a dummy hash when the email is unknown so both cases take the same time.
        $hash = $user['password_hash'] ?? '$2y$10$ff/hrjK18yURszxbqoGFh.qekIm/R4RpqCVtYflsIRJT06Lvx5Zzq';
        if (!password_verify($password, $hash) || $user === null) {
            $throttle->recordFailure();
            if ($throttle->isLocked()) {
                return [null, ['email' => 'Too many wrong attempts. For your security, login is locked for 10 minutes.']];
            }
            $left = $throttle->attemptsLeft();
            return [null, ['email' => "Email or password is incorrect. {$left} attempt" . ($left === 1 ? '' : 's') . ' left before login is locked for 10 minutes.']];
        }

        if ((int) $user['is_active'] !== 1) {
            return [null, ['email' => 'This account has been disabled. Please contact us.']];
        }

        $throttle->clear();
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->users->recordLogin((int) $user['id']);
        Auth::login($user);

        return [$user, []];
    }

    public function register(array $input): array
    {
        $v = new Validator($input);
        $v->required('first_name', 'First name')->length('first_name', 'First name', 2, 60)->name('first_name', 'First name')
          ->required('last_name', 'Last name')->length('last_name', 'Last name', 2, 60)->name('last_name', 'Last name')
          ->required('email', 'Email')->email('email')
          ->ghanaPhone('phone')
          ->required('password', 'Password')->password('password')
          ->required('password_confirm', 'Password confirmation')
          ->matches('password_confirm', 'password', 'Passwords do not match.');

        if (!isset($v->errors()['email']) && $this->users->emailExists($v->value('email'))) {
            $v->add('email', 'An account with this email already exists. Try logging in.');
        }
        if ($v->fails()) {
            return [null, $v->errors()];
        }

        $phone = $v->value('phone') === '' ? null : Validator::normalisePhone($v->value('phone'));
        $id = $this->users->createCustomer(
            $v->value('first_name'),
            $v->value('last_name'),
            $v->value('email'),
            $phone,
            $v->value('password')
        );

        // No automatic login: the customer is sent to the login page to sign in.
        $user = $this->users->findById($id);

        return [$user, []];
    }
}
