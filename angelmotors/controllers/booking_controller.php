<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Customer service booking: validation and creation.
 */

declare(strict_types=1);

final class BookingController
{
    /** @return array{0: ?string, 1: array} [booking ref, field errors] */
    public function book(array $in, array $user): array
    {
        $errors = [];
        $catalog = new VehicleCatalog();

        // Service
        $service = null;
        foreach ((new Service())->active() as $s) {
            if ((int) $s['id'] === input_int($in, 'service_id')) {
                $service = $s;
            }
        }
        if (!$service) {
            $errors['service_id'] = 'Choose a service.';
        }

        // Vehicle: a saved one, or make/model/year typed in now
        $vehicleId = null;
        $vehicleLabel = '';
        $savedId = input_int($in, 'vehicle_id');
        if ($savedId) {
            $v = $catalog->findForUser($savedId, (int) $user['id']);
            if ($v) {
                $vehicleId = (int) $v['id'];
                $vehicleLabel = $v['year'] . ' ' . $v['make_name'] . ' ' . $v['model_name'];
            } else {
                $errors['vehicle'] = 'Choose one of your vehicles.';
            }
        } else {
            $resolved = $catalog->resolve(input_int($in, 'make'), input_int($in, 'model'), input_int($in, 'year'));
            if (!$resolved || !$resolved['model_id'] || !$resolved['year']) {
                $errors['vehicle'] = 'Choose your car\'s make, model and year.';
            } else {
                $vehicleLabel = $resolved['label'];
                $reg = strtoupper(preg_replace('/\s+/', ' ', mb_substr(input_str($in, 'registration'), 0, 20)));
                if ($reg !== '' && !preg_match('/^[A-Z0-9 -]{3,20}$/', $reg)) {
                    $errors['registration'] = 'Enter a number plate like GR 1234-21, or leave it empty.';
                } elseif (!empty($in['save_vehicle'])) {
                    $vehicleId = $catalog->addForUser((int) $user['id'], $resolved['model_id'], $resolved['year'], $reg !== '' ? $reg : null);
                }
                if ($reg !== '') {
                    $vehicleLabel .= ' (' . $reg . ')';
                }
            }
        }

        // Date and time
        $date = input_str($in, 'date');
        $slot = input_str($in, 'slot');
        if ($date === '' || $slot === '') {
            $errors['when'] = 'Choose a date and time.';
        } elseif (!Schedule::isBookable($date, $slot)) {
            $errors['when'] = 'That time is not available. Please choose another.';
        }

        // Phone, so we can confirm (saved to the account if it was missing)
        $phone = $user['phone'] ?? '';
        if ($phone === '' || $phone === null) {
            $phone = Validator::normalisePhone(input_str($in, 'phone')) ?? '';
            if ($phone === '') {
                $errors['phone'] = 'Enter a Ghana phone number so we can confirm, e.g. 024 123 4567.';
            }
        }

        $notes = mb_substr(input_str($in, 'notes'), 0, 500);

        // Preferred technician (optional): left empty, any technician can accept the job.
        $technicianId = input_int($in, 'technician_id') ?: null;
        if ($technicianId !== null && !(new User())->isActiveTechnician($technicianId)) {
            $errors['technician_id'] = 'Choose a technician from the list, or "Any available technician".';
        }

        if ($errors) {
            return [null, $errors];
        }

        if (($user['phone'] ?? '') === '' || $user['phone'] === null) {
            (new User())->updatePhone((int) $user['id'], $phone);
        }

        [$ref, $error] = (new Booking())->create(
            (int) $user['id'], (int) $service['id'], $vehicleId, mb_substr($vehicleLabel, 0, 120),
            $date, $slot, $notes !== '' ? $notes : null, $technicianId
        );
        return $error ? [null, ['when' => $error]] : [$ref, []];
    }
}
