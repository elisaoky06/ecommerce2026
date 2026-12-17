<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Vehicle reference data (makes, models, year ranges) and customers' saved vehicles.
 */

declare(strict_types=1);

final class VehicleCatalog extends Model
{
    public function makes(): array
    {
        return $this->fetchAll('SELECT id, name, slug FROM am_vehicle_makes WHERE is_active = 1 ORDER BY sort_order, name');
    }

    public function models(): array
    {
        return $this->fetchAll(
            'SELECT id, make_id, name, slug, year_start, year_end
               FROM am_vehicle_models WHERE is_active = 1 ORDER BY name'
        );
    }

    /** Compact data for the make -> model -> year dropdowns (embedded as JSON). */
    public function finderData(): array
    {
        $currentYear = (int) date('Y');
        $models = [];
        foreach ($this->models() as $m) {
            $models[(int) $m['make_id']][] = [
                'id'   => (int) $m['id'],
                'name' => $m['name'],
                'from' => (int) $m['year_start'],
                'to'   => (int) ($m['year_end'] ?? $currentYear),
            ];
        }
        return ['makes' => $this->makes(), 'models' => $models];
    }

    /**
     * Validate a make/model/year selection and build a label.
     * Returns null if the make is unknown. An invalid model or year is dropped.
     */
    public function resolve(int $makeId, int $modelId, int $year): ?array
    {
        if ($modelId > 0) {
            $model = $this->fetchOne(
                'SELECT m.id, m.make_id, m.name, m.year_start, m.year_end, mk.name AS make_name
                   FROM am_vehicle_models m JOIN am_vehicle_makes mk ON mk.id = m.make_id
                  WHERE m.id = ? AND m.is_active = 1',
                [$modelId]
            );
            if ($model && ($makeId === 0 || (int) $model['make_id'] === $makeId)) {
                $yearEnd = (int) ($model['year_end'] ?? date('Y'));
                $year = ($year >= (int) $model['year_start'] && $year <= $yearEnd) ? $year : 0;
                return [
                    'make_id'  => (int) $model['make_id'],
                    'model_id' => (int) $model['id'],
                    'year'     => $year,
                    'label'    => trim(($year ?: '') . ' ' . $model['make_name'] . ' ' . $model['name']),
                ];
            }
        }
        if ($makeId > 0) {
            $make = $this->fetchOne('SELECT id, name FROM am_vehicle_makes WHERE id = ? AND is_active = 1', [$makeId]);
            if ($make) {
                return ['make_id' => (int) $make['id'], 'model_id' => 0, 'year' => 0, 'label' => $make['name']];
            }
        }
        return null;
    }

    // ---------------- Admin ----------------

    /** All makes (active or not) with their models and usage counts. */
    public function makesWithModels(): array
    {
        $makes = $this->fetchAll('SELECT * FROM am_vehicle_makes ORDER BY sort_order, name');
        $models = $this->fetchAll(
            'SELECT m.*, (SELECT COUNT(*) FROM am_product_fitment f WHERE f.model_id = m.id) AS fitment_count
               FROM am_vehicle_models m ORDER BY m.name'
        );
        $byMake = [];
        foreach ($models as $m) {
            $byMake[(int) $m['make_id']][] = $m;
        }
        foreach ($makes as &$mk) {
            $mk['models'] = $byMake[(int) $mk['id']] ?? [];
        }
        return $makes;
    }

    public function findMake(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_vehicle_makes WHERE id = ?', [$id]);
    }

    public function findModelRow(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_vehicle_models WHERE id = ?', [$id]);
    }

    public function makeTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) $this->fetchOne('SELECT 1 FROM am_vehicle_makes WHERE (name = ? OR slug = ?) AND id <> ?', [$name, slugify($name), $exceptId]);
    }

    public function modelTaken(int $makeId, string $name, int $exceptId = 0): bool
    {
        return (bool) $this->fetchOne(
            'SELECT 1 FROM am_vehicle_models WHERE make_id = ? AND (name = ? OR slug = ?) AND id <> ?',
            [$makeId, $name, slugify($name), $exceptId]
        );
    }

    public function saveMake(?int $id, string $name, int $sortOrder, bool $active): void
    {
        $params = [$name, slugify($name), $sortOrder, $active ? 1 : 0];
        if ($id) {
            $this->run('UPDATE am_vehicle_makes SET name = ?, slug = ?, sort_order = ?, is_active = ? WHERE id = ?', [...$params, $id]);
        } else {
            $this->run('INSERT INTO am_vehicle_makes (name, slug, sort_order, is_active) VALUES (?, ?, ?, ?)', $params);
        }
    }

    public function saveModel(?int $id, int $makeId, string $name, int $from, ?int $to, bool $active): void
    {
        $params = [$makeId, $name, slugify($name), $from, $to, $active ? 1 : 0];
        if ($id) {
            $this->run('UPDATE am_vehicle_models SET make_id = ?, name = ?, slug = ?, year_start = ?, year_end = ?, is_active = ? WHERE id = ?', [...$params, $id]);
        } else {
            $this->run('INSERT INTO am_vehicle_models (make_id, name, slug, year_start, year_end, is_active) VALUES (?, ?, ?, ?, ?, ?)', $params);
        }
    }

    /** Save a vehicle to a customer's garage (skips exact duplicates). Returns its id. */
    public function addForUser(int $userId, int $modelId, int $year, ?string $registration): int
    {
        $existing = $this->fetchOne(
            'SELECT id FROM am_vehicles WHERE user_id = ? AND model_id = ? AND year = ? AND (registration_number <=> ?)',
            [$userId, $modelId, $year, $registration]
        );
        if ($existing) {
            return (int) $existing['id'];
        }
        $isFirst = !$this->fetchOne('SELECT 1 FROM am_vehicles WHERE user_id = ?', [$userId]);
        $this->run(
            'INSERT INTO am_vehicles (user_id, model_id, year, registration_number, is_default) VALUES (?, ?, ?, ?, ?)',
            [$userId, $modelId, $year, $registration, $isFirst ? 1 : 0]
        );
        return $this->lastId();
    }

    public function setNickname(int $vehicleId, int $userId, ?string $nickname): void
    {
        $this->run('UPDATE am_vehicles SET nickname = ? WHERE id = ? AND user_id = ?', [$nickname, $vehicleId, $userId]);
    }

    /** Remove a saved vehicle. Past bookings keep their vehicle label (vehicle_id becomes NULL). */
    public function removeForUser(int $vehicleId, int $userId): void
    {
        $wasDefault = (bool) $this->fetchOne('SELECT 1 FROM am_vehicles WHERE id = ? AND user_id = ? AND is_default = 1', [$vehicleId, $userId]);
        $this->run('DELETE FROM am_vehicles WHERE id = ? AND user_id = ?', [$vehicleId, $userId]);
        if ($wasDefault) {
            $this->run('UPDATE am_vehicles SET is_default = 1 WHERE user_id = ? ORDER BY created_at LIMIT 1', [$userId]);
        }
    }

    public function setDefault(int $vehicleId, int $userId): void
    {
        $this->run('UPDATE am_vehicles SET is_default = (id = ?) WHERE user_id = ?', [$vehicleId, $userId]);
    }

    /** A customer's saved vehicles ("My garage"). */
    public function forUser(int $userId): array
    {
        return $this->fetchAll(
            'SELECT v.id, v.year, v.nickname, v.registration_number, v.is_default,
                    m.id AS model_id, m.name AS model_name, mk.id AS make_id, mk.name AS make_name
               FROM am_vehicles v
               JOIN am_vehicle_models m ON m.id = v.model_id
               JOIN am_vehicle_makes mk ON mk.id = m.make_id
              WHERE v.user_id = ?
              ORDER BY v.is_default DESC, v.created_at',
            [$userId]
        );
    }

    public function findForUser(int $vehicleId, int $userId): ?array
    {
        foreach ($this->forUser($userId) as $v) {
            if ((int) $v['id'] === $vehicleId) {
                return $v;
            }
        }
        return null;
    }
}
