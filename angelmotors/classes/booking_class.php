<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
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
               FROM am_bookings b JOIN am_services s ON s.id = b.service_id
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
               FROM am_bookings b
               JOIN am_services s ON s.id = b.service_id
               JOIN am_users u ON u.id = b.user_id
              WHERE b.booking_date >= CURDATE() AND b.status <> 'cancelled'
              ORDER BY b.booking_date, b.time_slot
              LIMIT {$limit}"
        );
    }

    public function countOn(string $date): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM am_bookings WHERE booking_date = ? AND status <> 'cancelled'",
            [$date]
        )->fetchColumn();
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM am_bookings WHERE status = ?', [$status])->fetchColumn();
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
            "SELECT booking_date, time_slot, COUNT(*) AS n FROM am_bookings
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
    public function create(int $userId, int $serviceId, ?int $vehicleId, string $vehicleLabel, string $date, string $slot, ?string $notes, ?int $technicianId = null): array
    {
        $this->db->beginTransaction();
        try {
            // Lock this slot's existing bookings while we count them.
            $this->run(
                "SELECT id FROM am_bookings WHERE booking_date = ? AND time_slot = ? AND status <> 'cancelled' FOR UPDATE",
                [$date, $slot]
            );
            $count = (int) $this->run(
                "SELECT COUNT(*) FROM am_bookings WHERE booking_date = ? AND time_slot = ? AND status <> 'cancelled'",
                [$date, $slot]
            )->fetchColumn();
            if ($count >= Schedule::bays()) {
                $this->db->rollBack();
                return [null, 'Sorry, that time was just taken. Please choose another slot.'];
            }
            $clash = $this->fetchOne(
                "SELECT 1 FROM am_bookings WHERE user_id = ? AND booking_date = ? AND time_slot = ? AND status <> 'cancelled'",
                [$userId, $date, $slot]
            );
            if ($clash) {
                $this->db->rollBack();
                return [null, 'You already have a booking at that time.'];
            }

            do {
                $ref = 'BK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            } while ($this->fetchOne('SELECT 1 FROM am_bookings WHERE booking_ref = ?', [$ref]));

            $this->run(
                "INSERT INTO am_bookings (booking_ref, user_id, service_id, technician_id, vehicle_id, vehicle_label, booking_date, time_slot, status, customer_notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)",
                [$ref, $userId, $serviceId, $technicianId, $vehicleId, $vehicleLabel, $date, $slot, $notes]
            );
            $this->run(
                "INSERT INTO am_booking_status_history (booking_id, status, note, changed_by) VALUES (?, 'pending', 'Booking received. We will confirm shortly.', ?)",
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
               FROM am_bookings b JOIN am_services s ON s.id = b.service_id
              WHERE b.booking_ref = ? AND b.user_id = ?',
            [$ref, $userId]
        );
    }

    /** Customer cancels their own pending/confirmed booking. */
    public function cancelByCustomer(int $id, int $userId): bool
    {
        $this->db->beginTransaction();
        $b = $this->fetchOne("SELECT status FROM am_bookings WHERE id = ? AND user_id = ? FOR UPDATE", [$id, $userId]);
        if (!$b || !in_array($b['status'], ['pending', 'confirmed'], true)) {
            $this->db->rollBack();
            return false;
        }
        $this->run("UPDATE am_bookings SET status = 'cancelled' WHERE id = ?", [$id]);
        $this->run(
            "INSERT INTO am_booking_status_history (booking_id, status, note, changed_by) VALUES (?, 'cancelled', 'Cancelled by customer.', ?)",
            [$id, $userId]
        );
        $this->db->commit();
        return true;
    }

    // ---------------- Technicians ----------------

    private const TECH_SELECT =
        "SELECT b.*, s.name AS service_name, s.duration_minutes, s.price_from,
                CONCAT(u.first_name, ' ', u.last_name) AS customer, u.phone AS customer_phone, u.email AS customer_email,
                CONCAT(t.first_name, ' ', t.last_name) AS technician_name
           FROM am_bookings b
           JOIN am_services s ON s.id = b.service_id
           JOIN am_users u ON u.id = b.user_id
           LEFT JOIN am_users t ON t.id = b.technician_id";

    /**
     * A technician's jobs, grouped for their dashboard:
     *   requests  - customers asked for this technician; waiting for them to accept
     *   open      - no technician chosen; any technician can accept
     *   upcoming  - accepted (confirmed) or being worked on (in progress)
     *   done      - completed recently
     */
    public function forTechnician(int $techId): array
    {
        return [
            'requests' => $this->fetchAll(self::TECH_SELECT . " WHERE b.status = 'pending' AND b.technician_id = ? AND b.booking_date >= CURDATE() ORDER BY b.booking_date, b.time_slot", [$techId]),
            'open'     => $this->fetchAll(self::TECH_SELECT . " WHERE b.status = 'pending' AND b.technician_id IS NULL AND b.booking_date >= CURDATE() ORDER BY b.booking_date, b.time_slot"),
            'upcoming' => $this->fetchAll(self::TECH_SELECT . " WHERE b.status IN ('confirmed', 'in_progress') AND b.technician_id = ? ORDER BY b.status = 'in_progress' DESC, b.booking_date, b.time_slot", [$techId]),
            'done'     => $this->fetchAll(self::TECH_SELECT . " WHERE b.status = 'completed' AND b.technician_id = ? ORDER BY b.completed_at DESC, b.booking_date DESC LIMIT 20", [$techId]),
        ];
    }

    /** Jobs completed and money collected by a technician (this month and all time). */
    public function technicianTotals(int $techId): array
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS jobs,
                    COALESCE(SUM(amount_paid), 0) AS collected,
                    COALESCE(SUM(completed_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS jobs_month,
                    COALESCE(SUM(CASE WHEN completed_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN amount_paid END), 0) AS collected_month
               FROM am_bookings WHERE technician_id = ? AND status = 'completed'",
            [$techId]
        ) ?? ['jobs' => 0, 'collected' => 0, 'jobs_month' => 0, 'collected_month' => 0];
    }

    public function findForTechnician(int $id): ?array
    {
        return $this->fetchOne(self::TECH_SELECT . ' WHERE b.id = ?', [$id]);
    }

    /**
     * Technician takes a job: one requested for them, or an open one.
     * @return ?string error message, or null on success
     */
    public function accept(int $id, int $techId, string $techName): ?string
    {
        return $this->techStep($id, function (array $b) use ($id, $techId, $techName): ?string {
            if ($b['status'] !== 'pending') {
                return 'This booking is no longer waiting to be accepted.';
            }
            if ($b['technician_id'] !== null && (int) $b['technician_id'] !== $techId) {
                return 'Another technician has already taken this job.';
            }
            $clash = $this->fetchOne(
                "SELECT booking_ref FROM am_bookings WHERE technician_id = ? AND booking_date = ? AND time_slot = ? AND status IN ('confirmed', 'in_progress') AND id <> ?",
                [$techId, $b['booking_date'], $b['time_slot'], $id]
            );
            if ($clash) {
                return "You already have job {$clash['booking_ref']} at that time.";
            }
            $this->run("UPDATE am_bookings SET technician_id = ?, status = 'confirmed', accepted_at = NOW() WHERE id = ?", [$techId, $id]);
            $this->log($id, 'confirmed', "Confirmed. Your technician is {$techName}.", $techId);
            return null;
        });
    }

    /** Technician can't take a job requested for them: it goes back to the open list. */
    public function decline(int $id, int $techId): ?string
    {
        return $this->techStep($id, function (array $b) use ($id, $techId): ?string {
            if ($b['status'] !== 'pending' || (int) $b['technician_id'] !== $techId) {
                return 'You can only pass on jobs that were requested for you and not yet accepted.';
            }
            $this->run('UPDATE am_bookings SET technician_id = NULL WHERE id = ?', [$id]);
            $this->log($id, 'pending', 'Your chosen technician is not available at that time. Another technician will confirm shortly.', $techId);
            return null;
        });
    }

    /** Car has arrived and work has started. */
    public function start(int $id, int $techId): ?string
    {
        return $this->techStep($id, function (array $b) use ($id, $techId): ?string {
            if ($b['status'] !== 'confirmed' || (int) $b['technician_id'] !== $techId) {
                return 'Only your confirmed jobs can be started.';
            }
            $this->run("UPDATE am_bookings SET status = 'in_progress' WHERE id = ?", [$id]);
            $this->log($id, 'in_progress', 'Your car is in the workshop and work has started.', $techId);
            return null;
        });
    }

    /** Service finished and paid. */
    public function complete(int $id, int $techId, float $amount, string $method, ?string $note): ?string
    {
        return $this->techStep($id, function (array $b) use ($id, $techId, $amount, $method, $note): ?string {
            if (!in_array($b['status'], ['confirmed', 'in_progress'], true) || (int) $b['technician_id'] !== $techId) {
                return 'Only your accepted jobs can be marked done.';
            }
            $this->run(
                "UPDATE am_bookings SET status = 'completed', completed_at = NOW(), payment_status = 'paid',
                        amount_paid = ?, payment_method = ?, paid_at = NOW() WHERE id = ?",
                [$amount, $method, $id]
            );
            $this->log($id, 'completed', 'Service completed and paid (' . money($amount) . '). Thank you!' . ($note ? ' ' . $note : ''), $techId);
            return null;
        });
    }

    /** Run a technician change inside a transaction with the booking row locked. */
    private function techStep(int $id, callable $step): ?string
    {
        $this->db->beginTransaction();
        try {
            $b = $this->fetchOne('SELECT * FROM am_bookings WHERE id = ? FOR UPDATE', [$id]);
            $error = $b ? $step($b) : 'Booking not found.';
            $error === null ? $this->db->commit() : $this->db->rollBack();
            return $error;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function log(int $id, string $status, ?string $note, int $userId): void
    {
        $this->run('INSERT INTO am_booking_status_history (booking_id, status, note, changed_by) VALUES (?, ?, ?, ?)', [$id, $status, $note, $userId]);
    }

    /** Admin assigns (or un-assigns) a technician. */
    public function assignTechnician(int $id, ?int $techId): void
    {
        $this->run('UPDATE am_bookings SET technician_id = ? WHERE id = ?', [$techId, $id]);
    }

    // ---------------- Admin ----------------

    /** Every booking on a date (including cancelled), with customer and service details. */
    public function forDate(string $date): array
    {
        return $this->fetchAll(
            "SELECT b.*, s.name AS service_name, s.duration_minutes,
                    CONCAT(u.first_name, ' ', u.last_name) AS customer, u.phone AS customer_phone, u.email AS customer_email,
                    CONCAT(t.first_name, ' ', t.last_name) AS technician_name
               FROM am_bookings b
               JOIN am_services s ON s.id = b.service_id
               JOIN am_users u ON u.id = b.user_id
               LEFT JOIN am_users t ON t.id = b.technician_id
              WHERE b.booking_date = ?
              ORDER BY b.time_slot, b.status = 'cancelled', b.id",
            [$date]
        );
    }

    /** Booking counts per day for a date range (for the week strip). */
    public function countsBetween(string $from, string $to): array
    {
        $rows = $this->fetchAll(
            "SELECT booking_date, COUNT(*) AS n FROM am_bookings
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
               FROM am_bookings b JOIN am_services s ON s.id = b.service_id JOIN am_users u ON u.id = b.user_id
              WHERE b.status = 'pending' AND b.booking_date >= CURDATE()
              ORDER BY b.booking_date, b.time_slot LIMIT {$limit}"
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_bookings WHERE id = ?', [$id]);
    }

    public function history(int $bookingId): array
    {
        return $this->fetchAll(
            "SELECT h.status, h.note, h.created_at, CONCAT(u.first_name, ' ', u.last_name) AS changed_by_name
               FROM am_booking_status_history h LEFT JOIN am_users u ON u.id = h.changed_by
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
            $current = $this->fetchOne('SELECT status FROM am_bookings WHERE id = ? FOR UPDATE', [$id]);
            $this->run(
                'UPDATE am_bookings SET status = ?, admin_notes = ?, quoted_price = ? WHERE id = ?',
                [$status, $adminNotes, $quotedPrice, $id]
            );
            if ($current && ($current['status'] !== $status || ($note ?? '') !== '')) {
                $this->run(
                    'INSERT INTO am_booking_status_history (booking_id, status, note, changed_by) VALUES (?, ?, ?, ?)',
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
