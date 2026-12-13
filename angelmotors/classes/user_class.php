<?php
/**
 * Users (customers and admins).
 */

declare(strict_types=1);

final class User extends Model
{
    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_users WHERE id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM am_users WHERE email = ?', [strtolower(trim($email))]);
    }

    public function emailExists(string $email): bool
    {
        return (bool) $this->fetchOne('SELECT 1 FROM am_users WHERE email = ?', [strtolower(trim($email))]);
    }

    /** Always creates a customer. Admins are promoted in the database, never through a form. */
    public function createCustomer(string $firstName, string $lastName, string $email, ?string $phone, string $password): int
    {
        return $this->insertUser($firstName, $lastName, $email, $phone, $password, 'customer');
    }

    /** Admin creates a technician account directly (Admin > Technicians). */
    public function createTechnician(string $firstName, string $lastName, string $email, ?string $phone, string $password): int
    {
        return $this->insertUser($firstName, $lastName, $email, $phone, $password, 'technician');
    }

    private function insertUser(string $firstName, string $lastName, string $email, ?string $phone, string $password, string $role): int
    {
        $this->run(
            'INSERT INTO am_users (first_name, last_name, email, phone, password_hash, role)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$firstName, $lastName, strtolower(trim($email)), $phone, password_hash($password, PASSWORD_DEFAULT), $role]
        );
        return $this->lastId();
    }

    public function recordLogin(int $id): void
    {
        $this->run('UPDATE am_users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function updatePhone(int $id, string $phone): void
    {
        $this->run('UPDATE am_users SET phone = ? WHERE id = ?', [$phone, $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $this->run('UPDATE am_users SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    /** Admin customer list with order and booking totals. */
    public function customers(string $q, int $page = 1, int $perPage = 25): array
    {
        $where = "u.role = 'customer'";
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $params = [$like, $like, $like, $like];
        }
        $total = (int) $this->run("SELECT COUNT(*) FROM am_users u WHERE {$where}", $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $items = $this->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.is_active, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM am_orders o WHERE o.user_id = u.id) AS order_count,
                    (SELECT COALESCE(SUM(total), 0) FROM am_orders o WHERE o.user_id = u.id AND o.payment_status = 'paid') AS total_spent,
                    (SELECT COUNT(*) FROM am_bookings b WHERE b.user_id = u.id) AS booking_count,
                    (SELECT COUNT(*) FROM am_vehicles v WHERE v.user_id = u.id) AS vehicle_count
               FROM am_users u WHERE {$where}
              ORDER BY u.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function setActive(int $id, bool $active): void
    {
        $this->run("UPDATE am_users SET is_active = ? WHERE id = ? AND role = 'customer'", [$active ? 1 : 0, $id]);
    }

    // ---------------- Technicians ----------------

    /** Active technicians (for the booking form and admin). */
    public function technicians(bool $withStats = false): array
    {
        if (!$withStats) {
            return $this->fetchAll("SELECT id, first_name, last_name FROM am_users WHERE role = 'technician' AND is_active = 1 ORDER BY first_name, last_name");
        }
        return $this->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.is_active, u.last_login_at,
                    (SELECT COUNT(*) FROM am_bookings b WHERE b.technician_id = u.id AND b.status = 'pending') AS requests,
                    (SELECT COUNT(*) FROM am_bookings b WHERE b.technician_id = u.id AND b.status IN ('confirmed', 'in_progress')) AS active_jobs,
                    (SELECT COUNT(*) FROM am_bookings b WHERE b.technician_id = u.id AND b.status = 'completed') AS done_jobs,
                    (SELECT COALESCE(SUM(b.amount_paid), 0) FROM am_bookings b WHERE b.technician_id = u.id AND b.status = 'completed') AS collected
               FROM am_users u WHERE u.role = 'technician' ORDER BY u.is_active DESC, u.first_name, u.last_name"
        );
    }

    public function isActiveTechnician(int $id): bool
    {
        return (bool) $this->fetchOne("SELECT 1 FROM am_users WHERE id = ? AND role = 'technician' AND is_active = 1", [$id]);
    }

    /** Turn a customer account into a technician, or back. Admin accounts are never changed here. */
    public function setTechnician(int $id, bool $technician): bool
    {
        return $this->run(
            "UPDATE am_users SET role = ? WHERE id = ? AND role = ?",
            $technician ? ['technician', $id, 'customer'] : ['customer', $id, 'technician']
        )->rowCount() === 1;
    }
}
