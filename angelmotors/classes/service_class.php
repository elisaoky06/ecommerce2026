<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Workshop services shown on the homepage and offered for booking.
 */

declare(strict_types=1);

final class Service extends Model
{
    public function active(): array
    {
        return $this->fetchAll(
            'SELECT id, name, slug, short_description, price_from, duration_minutes, is_highlighted, image_path
               FROM am_services WHERE is_active = 1 ORDER BY sort_order, name'
        );
    }
}
