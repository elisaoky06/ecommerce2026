<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Checkout: validates the delivery/contact form and places the order.
 * Orders are created as pending + unpaid. If the customer chose to pay online,
 * actions/checkout.php then sends them to Paystack (see PaymentController).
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

        $payMethod = input_str($in, 'payment_method') ?: 'on_collection';
        if (!in_array($payMethod, ['on_collection', 'online'], true) || ($payMethod === 'online' && !Paystack::enabled())) {
            $v->add('payment_method', 'Choose how you would like to pay.');
        }

        $fulfilment = input_str($in, 'fulfilment');
        if (!in_array($fulfilment, ['pickup', 'delivery'], true)) {
            $v->add('fulfilment', 'Choose pickup or delivery.');
        }

        $lat = $lng = null;
        $fee = 0.0;
        if ($fulfilment === 'delivery') {
            // The map pin is the delivery location. Typed address fields are optional extra help for the rider.
            $v->length('delivery_address', 'Address', 0, 255)
              ->length('delivery_city', 'Town / city', 0, 80)
              ->length('delivery_landmark', 'Landmark', 0, 160);
            $region = input_str($in, 'delivery_region');
            if ($region !== '' && !in_array($region, self::REGIONS, true)) {
                $v->add('delivery_region', 'Choose your region from the list.');
            }
            $latIn = filter_var($in['delivery_lat'] ?? '', FILTER_VALIDATE_FLOAT);
            $lngIn = filter_var($in['delivery_lng'] ?? '', FILTER_VALIDATE_FLOAT);
            if ($latIn !== false && $lngIn !== false) {
                if ($latIn < self::GHANA['lat'][0] || $latIn > self::GHANA['lat'][1] || $lngIn < self::GHANA['lng'][0] || $lngIn > self::GHANA['lng'][1]) {
                    $v->add('delivery_pin', 'The map pin is outside Ghana. Move it to your delivery location.');
                } else {
                    [$lat, $lng] = [round($latIn, 6), round($lngIn, 6)];
                }
            } else {
                $v->add('delivery_pin', 'Drop a pin on the map where you want delivery, or type your address below and we will place the pin for you.');
            }
            if ($lat !== null) {
                $km = delivery_distance_km($lat, $lng);
                $maxKm = delivery_rates()['max_km'];
                if ($maxKm > 0 && $km > $maxKm) {
                    $v->add('delivery_pin', 'Sorry, we only deliver up to ' . (0 + $maxKm) . ' km from our shop. Please choose pickup instead.');
                } else {
                    $fee = delivery_fee_for_km($km);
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
            // No typed address: store the place name found under the pin, so staff still see a readable location.
            'delivery_address'  => $delivery ? ($v->value('delivery_address') ?: (mb_substr(input_str($in, 'delivery_pin_place'), 0, 255) ?: null)) : null,
            'delivery_city'     => $delivery ? ($v->value('delivery_city') ?: null) : null,
            'delivery_region'   => $delivery ? ($region ?: null) : null,
            'delivery_lat'      => $lat,
            'delivery_lng'      => $lng,
            'delivery_landmark' => $delivery ? ($v->value('delivery_landmark') ?: null) : null,
            'customer_notes'    => $v->value('customer_notes') ?: null,
            'payment_method'    => $payMethod,
        ], $fee);

        return $error ? [null, ['_cart' => $error]] : [$number, []];
    }
}
