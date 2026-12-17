<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

if (!Auth::check()) {
    flash('info', 'Please log in to complete your order.');
    $_SESSION['_intended'] = 'views/checkout.php';
    redirect('views/login.php');
}

[$number, $errors] = (new CheckoutController())->place($_POST, (int) Auth::id());

if ($errors) {
    remember_input($_POST);
    set_errors($errors);
    if (!isset($errors['_cart'])) {
        flash('error', 'Please check the highlighted fields.');
    }
    redirect('views/checkout.php');
}

clear_old_input();
$orderUrl = 'views/order.php?n=' . rawurlencode($number) . '&placed=1';

// Pay online: the order (and its stock) is saved first, then the customer pays on Paystack.
// If they cancel there, the order stays unpaid and can be paid later from the order page.
if (($_POST['payment_method'] ?? '') === 'online') {
    $order = (new Order())->findForCustomer($number, (int) Auth::id());
    try {
        $payUrl = (new PaymentController())->start($order);
        header('Location: ' . $payUrl, true, 303);
        exit;
    } catch (RuntimeException $e) {
        flash('error', 'Your order is saved, but ' . lcfirst($e->getMessage()) . ' You can pay from this page.');
    }
}
redirect($orderUrl);
