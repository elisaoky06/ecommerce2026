<?php
/**
 * Service bookings. The customer booking form arrives in step 6;
 * the admin schedule and status updates are here.
 */

declare(strict_types=1);

final class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];

    public function forUser(int $userId, int $limit = 10): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT b.id, b.booking_ref, b.booking_date, b.time_slot, b.status, b.vehicle_label, s.name AS service_name
               FROM bookings b JOIN services s ON s.id = b.service_id
              WHERE b.user_id = ?
              ORDER BY b.booking_date DESC, b.time_slot DESC
              LIMIT {$limit}",
            [$userId]
        );
    }

    /** Bookings from today onward, soonest first (admin dashboard). */
    public function upcoming(int $limit = 6): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT b.id, b.booking_ref, b.booking_date, b.time_slot, b.status, b.vehicle_label,
                    s.name AS service_name, CONCAT(u.first_name, ' ', u.last_name) AS customer
               FROM bookings b
               JOIN services s ON s.id = b.service_id
               JOIN users u ON u.id = b.user_id
              WHERE b.booking_date >= CURDATE() AND b.status <> 'cancelled'
              ORDER BY b.booking_date, b.time_slot
              LIMIT {$limit}"
        );
    }

    public function countOn(string $date): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status <> 'cancelled'",
            [$date]
        )->fetchColumn();
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM bookings WHERE status = ?', [$status])->fetchColumn();
    }

    // ---------------- Customer booking ----------------

    /**
     * Spaces left per date and slot for the bookable window:
     * ['2026-12-01' => ['08:00:00' => 3, '09:00:00' => 0, ...], ...]
     * Closed days and slots that are too soon are left out.
     */
    public function availability(): array
    {
        $dates = Schedule::bookableDates();
        $from = $dates[0]->format('Y-m-d');
        $to = end($dates)->format('Y-m-d');
        $rows = $this->fetchAll(
            "SELECT booking_date, time_slot, COUNT(*) AS n FROM bookings
              WHERE booking_date BETWEEN ? AND ? AND status <> 'cancelled'
              GROUP BY booking_date, time_slot",
            [$from, $to]
        );
        $taken = [];
        foreach ($rows as $r) {
            $taken[$r['booking_date']][$r['time_slot']] = (int) $r['n'];
        }
        $bays = Schedule::bays();
        $out = [];
        foreach ($dates as $d) {
            $key = $d->format('Y-m-d');
            if (Schedule::isClosed($d)) {
                continue;
            }
            foreach (Schedule::slots() as $slot) {
                if (Schedule::isBookable($key, $slot)) {
                    $out[$key][$slot] = max(0, $bays - ($taken[$key][$slot] ?? 0));
                }
            }
        }
        return $out;
    }

    /**
     * Create a booking if the slot still has space (checked under a row lock,
     * so two customers can't take the last bay at the same moment).
     * @return array{0: ?string, 1: ?string} [booking ref, error]
     */
    public function create(int $userId, int $serviceId, ?int $vehicleId, string $vehicleLabel, string $date, string $slot, ?string $notes): array
    {
        $this->db->beginTransaction();
        try {
            // Lock this slot's existing bookings while we count them.
            $this->run(
                "SELECT id FROM bookings WHERE booking_date = ? AND time_slot = ? AND status <> 'cancelled' FOR UPDATE",
                [$date, $slot]
            );
            $count = (int) $this->run(
                "SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND time_slot = ? AND status <> 'cancelled'",
                [$date, $slot]
            )->fetchColumn();
            if ($count >= Schedule::bays()) {
                $this->db->rollBack();
                return [null, 'Sorry, that time was just taken. Please choose another slot.'];
            }
            $clash = $this->fetchOne(
                "SELECT 1 FROM bookings WHERE user_id = ? AND booking_date = ? AND time_slot = ? AND status <> 'cancelled'",
                [$userId, $date, $slot]
            );
            if ($clash) {
                $this->db->rollBack();
                return [null, 'You already have a booking at that time.'];
            }

            do {
                $ref = 'BK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            } while ($this->fetchOne('SELECT 1 FROM bookings WHERE booking_ref = ?', [$ref]));

            $this->run(
                "INSERT INTO bookings (booking_ref, user_id, service_id, vehicle_id, vehicle_label, booking_date, time_slot, status, customer_notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)",
                [$ref, $userId, $serviceId, $vehicleId, $vehicleLabel, $date, $slot, $notes]
            );
            $this->run(
                "INSERT INTO booking_status_history (booking_id, status, note, changed_by) VALUES (?, 'pending', 'Booking received. We will confirm shortly.', ?)",
                [$this->lastId(), $userId]
            );
            $this->db->commit();
            return [$ref, null];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** A booking with service details, only if it belongs to this customer. */
    public function findForCustomer(string $ref, int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT b.*, s.name AS service_name, s.slug AS service_slug, s.duration_minutes, s.price_from, s.image_path
               FROM bookings b JOIN services s ON s.id = b.service_id
              WHERE b.booking_ref = ? AND b.user_id = ?',
            [$ref, $userId]
        );
    }

    /** Customer cancels their own pending/confirmed booking. */
    public function cancelByCustomer(int $id, int $userId): bool
    {
        $this->db->beginTransaction();
        $b = $this->fetchOne("SELECT status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE", [$id, $userId]);
        if (!$b || !in_array($b['status'], ['pending', 'confirmed'], true)) {
            $this->db->rollBack();
            return false;
        }
        $this->run("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$id]);
        $this->run(
            "INSERT INTO booking_status_history (booking_id, status, note, changed_by) VALUES (?, 'cancelled', 'Cancelled by customer.', ?)",
            [$id, $userId]
        );
        $this->db->commit();
        return true;
    }

    // ---------------- Admin ----------------

    /** Every booking on a date (including cancelled), with customer and service details. */
    public function forDate(string $date): array
    {
        return $this->fetchAll(
            "SELECT b.*, s.name AS service_name, s.duration_minutes,
                    CONCAT(u.first_name, ' ', u.last_name) AS customer, u.phone AS customer_phone, u.email AS customer_email
               FROM bookings b
               JOIN services s ON s.id = b.service_id
               JOIN users u ON u.id = b.user_id
              WHERE b.booking_date = ?
              ORDER BY b.time_slot, b.status = 'cancelled', b.id",
            [$date]
        );
    }

    /** Booking counts per day for a date range (for the week strip). */
    public function countsBetween(string $from, string $to): array
    {
        $rows = $this->fetchAll(
            "SELECT booking_date, COUNT(*) AS n FROM bookings
              WHERE booking_date BETWEEN ? AND ? AND status <> 'cancelled' GROUP BY booking_date",
            [$from, $to]
        );
        return array_column($rows, 'n', 'booking_date');
    }

    /** Bookings waiting for confirmation, soonest first. */
    public function pending(int $limit = 20): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT b.id, b.booking_ref, b.booking_date, b.time_slot, b.vehicle_label, s.name AS service_name,
                    CONCAT(u.first_name, ' ', u.last_name) AS customer
               FROM bookings b JOIN services s ON s.id = b.service_id JOIN users u ON u.id = b.user_id
              WHERE b.status = 'pending' AND b.booking_date >= CURDATE()
              ORDER BY b.booking_date, b.time_slot LIMIT {$limit}"
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM bookings WHERE id = ?', [$id]);
    }

    public function history(int $bookingId): array
    {
        return $this->fetchAll(
            "SELECT h.status, h.note, h.created_at, CONCAT(u.first_name, ' ', u.last_name) AS changed_by_name
               FROM booking_status_history h LEFT JOIN users u ON u.id = h.changed_by
              WHERE h.booking_id = ? ORDER BY h.created_at, h.id",
            [$bookingId]
        );
    }

    /**
     * Change status and log it in booking_status_history (shown on the customer's tracking timeline).
     * Admin notes and quoted price are updated at the same time.
     */
    public function updateStatus(int $id, string $status, ?string $note, ?string $adminNotes, ?float $quotedPrice, int $adminId): void
    {
        $this->db->beginTransaction();
        try {
            $current = $this->fetchOne('SELECT status FROM bookings WHERE id = ? FOR UPDATE', [$id]);
            $this->run(
                'UPDATE bookings SET status = ?, admin_notes = ?, quoted_price = ? WHERE id = ?',
                [$status, $adminNotes, $quotedPrice, $id]
            );
            if ($current && ($current['status'] !== $status || ($note ?? '') !== '')) {
                $this->run(
                    'INSERT INTO booking_status_history (booking_id, status, note, changed_by) VALUES (?, ?, ?, ?)',
                    [$id, $status, $note, $adminId]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
