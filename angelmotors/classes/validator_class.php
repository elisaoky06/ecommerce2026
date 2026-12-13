<?php
/**
 * Small input validator. Keeps the first error per field.
 *
 *   $v = new Validator($_POST);
 *   $v->required('email', 'Email')->email('email');
 *   if ($v->fails()) { $errors = $v->errors(); }
 */

declare(strict_types=1);

final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    public function value(string $key): string
    {
        return input_str($this->data, $key);
    }

    public function required(string $key, string $label): self
    {
        if ($this->value($key) === '') {
            $this->add($key, "{$label} is required.");
        }
        return $this;
    }

    public function length(string $key, string $label, int $min, int $max): self
    {
        $len = mb_strlen($this->value($key));
        if ($len > 0 && ($len < $min || $len > $max)) {
            $this->add($key, "{$label} must be between {$min} and {$max} characters.");
        }
        return $this;
    }

    public function name(string $key, string $label): self
    {
        $value = $this->value($key);
        if ($value !== '' && !preg_match("/^[\p{L}][\p{L}\p{M}' .-]*$/u", $value)) {
            $this->add($key, "{$label} can only contain letters, spaces, hyphens and apostrophes.");
        }
        return $this;
    }

    public function email(string $key): self
    {
        $value = $this->value($key);
        if ($value !== '' && (strlen($value) > 190 || !filter_var($value, FILTER_VALIDATE_EMAIL))) {
            $this->add($key, 'Enter a valid email address.');
        }
        return $this;
    }

    /** Ghana mobile/landline: 0XXXXXXXXX or +233XXXXXXXXX (spaces and dashes allowed). */
    public function ghanaPhone(string $key): self
    {
        $value = $this->value($key);
        if ($value !== '' && self::normalisePhone($value) === null) {
            $this->add($key, 'Enter a Ghana phone number, e.g. 024 123 4567.');
        }
        return $this;
    }

    /** At least 8 characters with a letter and a number. bcrypt only uses the first 72 bytes. */
    public function password(string $key): self
    {
        $value = $this->value($key);
        if ($value === '') {
            return $this;
        }
        if (strlen($value) < 8 || strlen($value) > 72) {
            $this->add($key, 'Password must be 8 to 72 characters long.');
        } elseif (!preg_match('/[A-Z]/', $value) || !preg_match('/[a-z]/', $value)
               || !preg_match('/\d/', $value) || !preg_match('/[^A-Za-z0-9]/', $value)) {
            $this->add($key, 'Password must include an uppercase letter, a lowercase letter, a number and a symbol (e.g. ! @ # ?).');
        }
        return $this;
    }

    /**
     * Only checks the match when both fields are otherwise fine, so a weak password
     * shows the password-rules message alone, not "do not match" as well.
     */
    public function matches(string $key, string $otherKey, string $message): self
    {
        if (isset($this->errors[$key]) || isset($this->errors[$otherKey])) {
            return $this;
        }
        if ($this->value($key) !== $this->value($otherKey)) {
            $this->add($key, $message);
        }
        return $this;
    }

    public function add(string $key, string $message): void
    {
        $this->errors[$key] ??= $message;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /** "024 123-4567" -> "0241234567", "+233 24 123 4567" -> "0241234567"; null if invalid. */
    public static function normalisePhone(string $phone): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', $phone) ?? '';
        if (preg_match('/^\+?233(\d{9})$/', $digits, $m)) {
            return '0' . $m[1];
        }
        return preg_match('/^0\d{9}$/', $digits) ? $digits : null;
    }
}
