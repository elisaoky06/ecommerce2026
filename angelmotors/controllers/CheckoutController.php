<?php
/**
 * Checkout: validates the delivery/contact form and places the order.
 * Online payment (Paystack) is added in a later step; orders are created
 * as pending + unpaid.
 */

declare(strict_types=1);

final class CheckoutController
{
    public const REGIONS = [
        'Greater Accra', 'Ashanti', 'Central', 'Eastern', 'Western', 'Western North', 'Volta', 'Oti',
        'Northern', 'Savannah', 'North East', 'Upper East', 'Upper West', 'Bono', 'Bono East', 'Ahafo',
    ];

    /** Rough bounding box of Ghana, to reject map pins dropped elsewhere. */
    private const GHANA = ['lat' => [4.5, 11.3], 'lng' => [-3.4, 1.3]];

    /** @return array{0: ?string, 1: array} [order number, field errors] */
    public function place(array $in, int $userId): array
    {
        // The form asks for first and last name separately; the order stores one contact name.
        $in['contact_name'] = trim(input_str($in, 'first_name') . ' ' . input_str($in, 'last_name'));

        $v = new Validator($in);
        $v->required('first_name', 'First name')->length('first_name', 'First name', 2, 60)->name('first_name', 'First name')
          ->required('last_name', 'Last name')->length('last_name', 'Last name', 2, 60)->name('last_name', 'Last name')
          ->required('contact_phone', 'Phone number')->ghanaPhone('contact_phone')
          ->required('contact_email', 'Email')->email('contact_email')
          ->length('customer_notes', 'Notes', 0, 500);
        if (empty($in['agree'])) {
            $v->add('agree', 'Please tick the box to agree before placing your order.');
        }

        $fulfilment = input_str($in, 'fulfilment');
        if (!in_array($fulfilment, ['pickup', 'delivery'], true)) {
            $v->add('fulfilment', 'Choose pickup or delivery.');
        }

        $lat = $lng = null;
        if ($fulfilment === 'delivery') {
            $v->required('delivery_address', 'Delivery address')->length('delivery_address', 'Delivery address', 5, 255)
              ->required('delivery_city', 'Town / city')->length('delivery_city', 'Town / city', 2, 80)
              ->length('delivery_landmark', 'Landmark', 0, 160);
            if (!in_array(input_str($in, 'delivery_region'), self::REGIONS, true)) {
                $v->add('delivery_region', 'Choose your region.');
            }
            $latIn = filter_var($in['delivery_lat'] ?? '', FILTER_VALIDATE_FLOAT);
            $lngIn = filter_var($in['delivery_lng'] ?? '', FILTER_VALIDATE_FLOAT);
            if ($latIn !== false && $lngIn !== false) {
                if ($latIn < self::GHANA['lat'][0] || $latIn > self::GHANA['lat'][1] || $lngIn < self::GHANA['lng'][0] || $lngIn > self::GHANA['lng'][1]) {
                    $v->add('delivery_pin', 'The map pin is outside Ghana. Move it to your delivery location.');
                } else {
                    [$lat, $lng] = [round($latIn, 6), round($lngIn, 6)];
                }
            }
        }

        if ($v->fails()) {
            return [null, $v->errors()];
        }

        $delivery = $fulfilment === 'delivery';
        [$number, $error] = (new Order())->placeFromCart($userId, [
            'contact_name'      => $v->value('contact_name'),
            'contact_phone'     => Validator::normalisePhone($v->value('contact_phone')),
            'contact_email'     => strtolower($v->value('contact_email')),
            'fulfilment'        => $fulfilment,
            'delivery_address'  => $delivery ? $v->value('delivery_address') : null,
            'delivery_city'     => $delivery ? $v->value('delivery_city') : null,
            'delivery_region'   => $delivery ? input_str($in, 'delivery_region') : null,
            'delivery_lat'      => $lat,
            'delivery_lng'      => $lng,
            'delivery_landmark' => $delivery ? ($v->value('delivery_landmark') ?: null) : null,
            'customer_notes'    => $v->value('customer_notes') ?: null,
        ], (float) config('shop.delivery_fee', 0));

        return $error ? [null, ['_cart' => $error]] : [$number, []];
    }
}
