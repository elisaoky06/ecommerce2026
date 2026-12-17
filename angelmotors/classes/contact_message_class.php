<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Messages sent through the Contact page.
 */

declare(strict_types=1);

final class ContactMessage extends Model
{
    public function create(string $name, string $email, ?string $phone, string $message, ?int $userId, string $ipHash): void
    {
        $this->run(
            'INSERT INTO am_contact_messages (name, email, phone, message, user_id, ip_hash) VALUES (?, ?, ?, ?, ?, ?)',
            [$name, $email, $phone, $message, $userId, $ipHash]
        );
    }

    /** Messages from this IP in the last hour (simple spam limit). */
    public function recentFrom(string $ipHash): int
    {
        return (int) $this->run(
            'SELECT COUNT(*) FROM am_contact_messages WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 1 HOUR)',
            [$ipHash]
        )->fetchColumn();
    }

    public function all(string $filter = ''): array
    {
        $where = $filter === 'unread' ? 'WHERE is_read = 0' : '';
        return $this->fetchAll("SELECT * FROM am_contact_messages {$where} ORDER BY created_at DESC LIMIT 200");
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM am_contact_messages WHERE id = ?', [$id]);
    }

    public function countUnread(): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM am_contact_messages WHERE is_read = 0')->fetchColumn();
    }

    public function setRead(int $id, bool $read): void
    {
        $this->run('UPDATE am_contact_messages SET is_read = ? WHERE id = ?', [$read ? 1 : 0, $id]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM am_contact_messages WHERE id = ?', [$id]);
    }
}
