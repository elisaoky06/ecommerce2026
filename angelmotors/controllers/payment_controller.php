<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Online payment flow (Paystack):
 *   start()   -> records a payment attempt and returns Paystack's payment page URL
 *   confirm() -> verifies the result with Paystack and marks the order paid
 * confirm() is used by both the customer's return page and the webhook, and is
 * safe to run more than once for the same payment.
 */

declare(strict_types=1);

final class PaymentController
{
    private PDO $db;

    public function __construct(private ?Paystack $paystack = null)
    {
        $this->paystack ??= new Paystack();
        $this->db = Database::connection();
    }

    /** Can this order still be paid online? */
    public static function payable(array $order): bool
    {
        return Paystack::enabled()
            && $order['payment_status'] !== 'paid'
            && !in_array($order['status'], ['cancelled', 'completed'], true);
    }

    /**
     * @return string Paystack payment page URL
     * @throws RuntimeException
     */
    public function start(array $order): string
    {
        if (!self::payable($order)) {
            throw new RuntimeException('This order cannot be paid online.');
        }
        $amount = (int) round((float) $order['total'] * 100); // pesewas
        $reference = $order['order_number'] . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->prepare('INSERT INTO am_payments (order_id, provider, reference, amount, currency, status) VALUES (?, \'paystack\', ?, ?, ?, \'initialized\')')
            ->execute([(int) $order['id'], $reference, $order['total'], $order['currency'] ?: 'GHS']);
        $this->db->prepare('UPDATE am_orders SET payment_method = \'online\' WHERE id = ?')->execute([(int) $order['id']]);

        return $this->paystack->initialize(
            (string) $order['contact_email'],
            $amount,
            $reference,
            absolute_url('views/payment_callback.php'),
            ['order_number' => $order['order_number']]
        );
    }

    /**
     * Check a payment with Paystack and update our records.
     * @return array{status: string, order_number: ?string, message: string}
     *         status: paid | pending | failed | unknown
     */
    public function confirm(string $reference): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, o.order_number, o.total AS order_total, o.payment_status AS order_payment_status
               FROM am_payments p JOIN am_orders o ON o.id = p.order_id WHERE p.reference = ?'
        );
        $stmt->execute([$reference]);
        $pay = $stmt->fetch();
        if (!$pay) {
            return ['status' => 'unknown', 'order_number' => null, 'message' => 'We could not find that payment.'];
        }
        if ($pay['status'] === 'success') {
            return ['status' => 'paid', 'order_number' => $pay['order_number'], 'message' => 'Payment received.'];
        }

        try {
            $data = $this->paystack->verify($reference);
        } catch (RuntimeException $e) {
            return ['status' => 'pending', 'order_number' => $pay['order_number'], 'message' => $e->getMessage()];
        }

        $expected = (int) round((float) $pay['amount'] * 100);
        $status = (string) ($data['status'] ?? '');
        $ok = $status === 'success'
            && (int) ($data['amount'] ?? 0) === $expected
            && strtoupper((string) ($data['currency'] ?? '')) === strtoupper((string) $pay['currency'])
            && (string) ($data['reference'] ?? '') === $reference;

        $newStatus = $ok ? 'success' : (in_array($status, ['failed', 'abandoned'], true) ? $status : 'initialized');
        if ($status === 'success' && !$ok) {
            // Paid, but not the amount we asked for: never mark the order paid automatically.
            $newStatus = 'failed';
            error_log('Paystack amount/currency mismatch for ' . $reference);
        }

        $justPaid = false;
        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare(
                'UPDATE am_payments SET status = ?, channel = ?, gateway_response = ?, raw_response = ?, paid_at = ?
                  WHERE id = ? AND status <> \'success\''
            );
            $update->execute([
                $newStatus,
                isset($data['channel']) ? substr((string) $data['channel'], 0, 30) : null,
                isset($data['gateway_response']) ? substr((string) $data['gateway_response'], 0, 255) : null,
                json_encode($data),
                $ok ? date('Y-m-d H:i:s') : null,
                (int) $pay['id'],
            ]);
            // Only the request that actually records the payment (the customer's return
            // or Paystack's webhook, whichever comes first) moves the order on.
            $justPaid = $ok && $update->rowCount() === 1;
            if ($justPaid) {
                // Paid -> lined up for delivery/pickup straight away; no staff step needed.
                $this->db->prepare(
                    "UPDATE am_orders SET payment_status = 'paid', payment_method = 'online',
                            status = IF(status = 'pending', 'processing', status) WHERE id = ?"
                )->execute([(int) $pay['order_id']]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        if ($justPaid) {
            OrderAutomation::afterPayment((int) $pay['order_id']); // invoice email + SMS
        }

        return match (true) {
            $ok => ['status' => 'paid', 'order_number' => $pay['order_number'], 'message' => 'Payment received. Thank you!'],
            $newStatus === 'initialized' => ['status' => 'pending', 'order_number' => $pay['order_number'], 'message' => 'Your payment is still being processed. Refresh this page in a minute.'],
            default => ['status' => 'failed', 'order_number' => $pay['order_number'], 'message' => 'The payment did not go through' . (!empty($data['gateway_response']) ? ' (' . $data['gateway_response'] . ')' : '') . '. You have not been charged; you can try again.'],
        };
    }
}
