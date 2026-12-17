<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Team members shown on the "Meet The Angels" page.
 */

declare(strict_types=1);

final class TeamMember extends Model
{
    public function active(): array
    {
        return $this->fetchAll('SELECT * FROM am_team_members WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM am_team_members ORDER BY sort_order, id');
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_team_members WHERE id = ?', [$id]);
    }

    public function save(?int $id, array $d): int
    {
        $cols = ['name', 'role', 'bio', 'specialties', 'years_experience', 'facebook_url', 'instagram_url', 'linkedin_url', 'is_lead', 'sort_order', 'is_active'];
        $values = array_map(fn ($c) => $d[$c], $cols);

        // Only one person can be the lead (centred when the page opens).
        if (!empty($d['is_lead'])) {
            $this->run('UPDATE am_team_members SET is_lead = 0 WHERE id <> ?', [(int) $id]);
        }
        if ($id) {
            $set = implode(', ', array_map(fn ($c) => "{$c} = ?", $cols));
            $this->run("UPDATE am_team_members SET {$set} WHERE id = ?", [...$values, $id]);
            return $id;
        }
        $this->run(
            'INSERT INTO am_team_members (' . implode(', ', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')',
            $values
        );
        return $this->lastId();
    }

    /** Set a new photo path; returns the old path so the file can be removed. */
    public function setPhoto(int $id, ?string $path): ?string
    {
        $old = $this->find($id)['photo_path'] ?? null;
        $this->run('UPDATE am_team_members SET photo_path = ? WHERE id = ?', [$path, $id]);
        return $old;
    }

    /** Returns the photo path (if any) so the file can be removed. */
    public function delete(int $id): ?string
    {
        $photo = $this->find($id)['photo_path'] ?? null;
        $this->run('DELETE FROM am_team_members WHERE id = ?', [$id]);
        return $photo;
    }
}
