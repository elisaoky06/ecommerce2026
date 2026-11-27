<?php
// All SHOPPN emails: invoice, welcome (on registration) and review request (after payment).
// Email problems are logged to error/error.log and never stop checkout or registration.

if (is_file(__DIR__ . '/../core/app_config.php')) {
    require_once __DIR__ . '/../core/app_config.php';
}

use PHPMailer\PHPMailer\PHPMailer;

function shoppn_log($message)
{
    error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, __DIR__ . '/../error/error.log');
}

// Loads PHPMailer from Composer (vendor/) or from a manually copied PHPMailer/ folder.
function load_phpmailer()
{
    if (class_exists(PHPMailer::class)) return true;

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        return class_exists(PHPMailer::class);
    }

    $src = __DIR__ . '/../PHPMailer/src/';
    if (is_file($src . 'PHPMailer.php')) {
        require_once $src . 'Exception.php';
        require_once $src . 'PHPMailer.php';
        require_once $src . 'SMTP.php';
        return true;
    }
    return false;
}

// $rows = CartController::getOrderById($order_id)
function build_invoice_html(array $rows)
{
    $o = $rows[0];
    $e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };

    $subtotal = 0;
    $itemRows = '';
    foreach ($rows as $r) {
        $line = $r['qty'] * $r['product_price'];
        $subtotal += $line;
        $itemRows .= '<tr>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;">' . $e($r['product_title']) . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;text-align:center;">' . (int)$r['qty'] . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;text-align:right;">GHS ' . number_format($r['product_price'], 2) . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;text-align:right;">GHS ' . number_format($line, 2) . '</td>'
            . '</tr>';
    }
    $total    = $o['amount_paid'] !== null ? (float)$o['amount_paid'] : $subtotal;
    $shipping = max(0, $total - $subtotal);

    $name    = $o['delivery_name'] ?: $o['customer_name'];
    $email   = $o['delivery_email'] ?: $o['customer_email'];

    return '<!DOCTYPE html><html><body style="margin:0;background:#f0ede6;font-family:Arial,Helvetica,sans-serif;color:#0a0a0a;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0ede6;padding:24px 0;"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;max-width:600px;">
  <tr><td style="background:#0a0a0a;color:#ffffff;padding:28px 32px;">
    <div style="font-family:Georgia,serif;font-size:28px;">SHOPPN by Elisa</div>
    <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#b89b6a;margin-top:6px;">Invoice</div>
  </td></tr>
  <tr><td style="padding:28px 32px;font-size:14px;line-height:1.6;">
    <p style="margin:0 0 16px;">Hi ' . $e($o['customer_name']) . ', thank you for your order.</p>
    <table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
      <tr>
        <td valign="top" width="50%">
          <strong>Invoice No:</strong> ' . $e($o['invoice_no']) . '<br>
          <strong>Order No:</strong> ' . (int)$o['order_id'] . '<br>
          <strong>Date:</strong> ' . $e($o['order_date']) . '<br>
          <strong>Paystack Ref:</strong> ' . $e($o['reference'] ?? '-') . '
        </td>
        <td valign="top" width="50%">
          <strong>Deliver to:</strong><br>
          ' . $e($name) . '<br>
          ' . $e($email) . '<br>
          ' . $e($o['delivery_phone'] ?? '') . '<br>
          ' . nl2br($e($o['delivery_address'] ?? '')) . '
        </td>
      </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;font-size:14px;border-collapse:collapse;">
      <tr style="background:#f0ede6;">
        <th style="padding:10px;text-align:left;">Product</th>
        <th style="padding:10px;text-align:center;">Qty</th>
        <th style="padding:10px;text-align:right;">Unit Price</th>
        <th style="padding:10px;text-align:right;">Subtotal</th>
      </tr>
      ' . $itemRows . '
      <tr><td colspan="3" style="padding:10px;text-align:right;">Items</td><td style="padding:10px;text-align:right;">GHS ' . number_format($subtotal, 2) . '</td></tr>
      <tr><td colspan="3" style="padding:10px;text-align:right;">Shipping</td><td style="padding:10px;text-align:right;">GHS ' . number_format($shipping, 2) . '</td></tr>
      <tr><td colspan="3" style="padding:10px;text-align:right;font-weight:bold;border-top:2px solid #0a0a0a;">Total</td>
          <td style="padding:10px;text-align:right;font-weight:bold;border-top:2px solid #0a0a0a;">GHS ' . number_format($total, 2) . '</td></tr>
    </table>
  </td></tr>
  <tr><td style="padding:18px 32px;font-size:12px;color:#6f6a60;border-top:1px solid #e5e0d6;">SHOPPN by Elisa &middot; This is your receipt for a payment made via Paystack.</td></tr>
</table>
</td></tr></table>
</body></html>';
}

// Sends one HTML email. Returns true if sent, false otherwise (the reason is logged).
function send_shoppn_email($to, $toName, $subject, $html, $plainText, $logLabel)
{
    try {
        if (!defined('SMTP_HOST')) {
            throw new Exception('core/app_config.php is missing (copy app_config.example.php).');
        }
        if (!load_phpmailer()) {
            throw new Exception('PHPMailer not found (run composer require phpmailer/phpmailer or copy PHPMailer/src).');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid recipient email: ' . $to);
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to, (string)$toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $plainText;

        $mail->send();
        return true;
    } catch (Throwable $e) {
        shoppn_log($logLabel . ' email failed (' . $to . '): ' . $e->getMessage());
        return false;
    }
}

// Sends $body to the browser and closes the connection, so slow work that
// follows (like sending an email) doesn't keep the user waiting.
function send_response_now($body)
{
    ignore_user_abort(true);
    set_time_limit(60);
    while (ob_get_level()) ob_end_clean();
    if (function_exists('fastcgi_finish_request')) {
        echo $body;
        fastcgi_finish_request();
        return;
    }
    header('Connection: close');
    header('Content-Encoding: none');
    header('Content-Length: ' . strlen($body));
    echo $body;
    flush();
}

// Full link to a page of the shop, e.g. site_url('views/products.php').
// Uses SITE_URL from core/app_config.php; falls back to the current host.
function site_url($path = '')
{
    if (defined('SITE_URL')) {
        $base = SITE_URL;
    } else {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base  = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost')
               . (defined('BASE_URL') ? BASE_URL : '/');
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

// Same look as the invoice: black header, white card, cream background.
function email_layout($heading, $bodyHtml)
{
    return '<!DOCTYPE html><html><body style="margin:0;background:#f0ede6;font-family:Arial,Helvetica,sans-serif;color:#0a0a0a;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0ede6;padding:24px 0;"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;max-width:600px;">
  <tr><td style="background:#0a0a0a;color:#ffffff;padding:28px 32px;">
    <div style="font-family:Georgia,serif;font-size:28px;">SHOPPN by Elisa</div>
    <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#b89b6a;margin-top:6px;">' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</div>
  </td></tr>
  <tr><td style="padding:28px 32px;font-size:14px;line-height:1.7;">' . $bodyHtml . '</td></tr>
  <tr><td style="padding:18px 32px;font-size:12px;color:#6f6a60;border-top:1px solid #e5e0d6;">SHOPPN by Elisa</td></tr>
</table>
</td></tr></table>
</body></html>';
}

function email_button($url, $label)
{
    return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;margin:8px 0 4px;padding:14px 28px;background:#0a0a0a;color:#ffffff;text-decoration:none;font-size:12px;letter-spacing:2px;text-transform:uppercase;">'
         . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
}

// $rows = CartController::getOrderById($order_id)
function send_invoice_email(array $rows)
{
    if (!$rows) return false;
    $o = $rows[0];
    return send_shoppn_email(
        $o['delivery_email'] ?: $o['customer_email'],
        $o['delivery_name'] ?: $o['customer_name'],
        'Your SHOPPN invoice #' . $o['invoice_no'],
        build_invoice_html($rows),
        'Thank you for your order #' . $o['order_id'] . ' (invoice ' . $o['invoice_no'] . ').',
        'Invoice (order ' . $o['order_id'] . ')'
    );
}

// Sent right after registration.
function send_welcome_email($email, $name)
{
    $shop = site_url('views/login.php');
    $body = '<p style="margin:0 0 16px;font-family:Georgia,serif;font-size:24px;">Welcome, ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '.</p>
        <p style="margin:0 0 16px;">Thank you for creating a SHOPPN account. Your account is ready &ndash; log in to browse our latest pieces, add favourites to your bag and check out securely with Paystack.</p>
        <p style="margin:0 0 24px;">' . email_button($shop, 'Shop') . '</p>
        <p style="margin:0;color:#6f6a60;font-size:12px;">Or copy this link: ' . htmlspecialchars($shop, ENT_QUOTES, 'UTF-8') . '</p>';

    return send_shoppn_email(
        $email, $name,
        'Welcome to SHOPPN by Elisa',
        email_layout('Welcome', $body),
        "Welcome to SHOPPN, $name! Log in to start shopping: $shop",
        'Welcome'
    );
}

// Sent after a paid order, alongside the invoice. Links to the order page, where each item has "Rate this item".
function send_review_request_email(array $rows)
{
    if (!$rows) return false;
    $o    = $rows[0];
    $name = $o['delivery_name'] ?: $o['customer_name'];
    $link = site_url('views/order_details.php?order_id=' . (int)$o['order_id']);

    $items = '';
    foreach ($rows as $r) {
        $items .= '<li style="margin:0 0 6px;">' . htmlspecialchars($r['product_title'], ENT_QUOTES, 'UTF-8') . '</li>';
    }

    $body = '<p style="margin:0 0 16px;">Hi ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>
        <p style="margin:0 0 16px;">Thank you for your order #' . (int)$o['order_id'] . '. We would love to hear what you think of your purchase:</p>
        <ul style="margin:0 0 20px;padding-left:20px;">' . $items . '</ul>
        <p style="margin:0 0 16px;">It only takes a minute &ndash; log in, open your order and click <strong>Rate this item</strong>. Your review helps other shoppers choose.</p>
        <p style="margin:0 0 24px;">' . email_button($link, 'Leave a review') . '</p>';

    return send_shoppn_email(
        $o['delivery_email'] ?: $o['customer_email'], $name,
        'How was your SHOPPN order?',
        email_layout('Tell us what you think', $body),
        "Thank you for your order #{$o['order_id']}. Leave a review: $link",
        'Review request (order ' . $o['order_id'] . ')'
    );
}

// Sent when an item a customer asked about is restocked. $p = StockClass::getStock() row.
function send_back_in_stock_email($email, $name, array $p)
{
    $e     = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
    $link  = site_url('views/products.php?pro_id=' . (int)$p['product_id']);
    $hello = trim((string)$name) !== '' ? 'Hi ' . $e($name) . ',' : 'Hello,';

    $body = '<p style="margin:0 0 16px;">' . $hello . '</p>
        <p style="margin:0 0 16px;">Good news &ndash; an item you asked us about is back in stock:</p>
        <p style="margin:0 0 6px;font-family:Georgia,serif;font-size:24px;">' . $e($p['product_title']) . '</p>
        <p style="margin:0 0 20px;">GHS ' . number_format((float)$p['product_price'], 2) . '</p>
        <p style="margin:0 0 16px;">Stock is limited, so grab it before it sells out again.</p>
        <p style="margin:0 0 24px;">' . email_button($link, 'Shop now') . '</p>
        <p style="margin:0;color:#6f6a60;font-size:12px;">You are receiving this because you asked to be notified when this item was restocked.</p>';

    return send_shoppn_email(
        $email, $name,
        'Back in stock: ' . $p['product_title'],
        email_layout('Back in stock', $body),
        $p['product_title'] . " is back in stock at SHOPPN. Shop now: $link",
        'Back in stock (product ' . (int)$p['product_id'] . ')'
    );
}

// Sent when the admin marks an order "shipped" or "delivered". $rows = CartController::getOrderById($order_id)
function send_order_status_email(array $rows, $status)
{
    if (!$rows) return false;
    $o      = $rows[0];
    $e      = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
    $name   = $o['delivery_name'] ?: $o['customer_name'];
    $link   = site_url('views/order_details.php?order_id=' . (int)$o['order_id']);
    $status = strtolower($status);

    if ($status === 'shipped') {
        $heading = 'Your order is on its way';
        $subject = 'Your SHOPPN order #' . (int)$o['order_id'] . ' has shipped';
        $intro   = 'Good news &ndash; your order #' . (int)$o['order_id'] . ' has been shipped and is on its way to you.';
    } elseif ($status === 'delivered') {
        $heading = 'Your order has been delivered';
        $subject = 'Your SHOPPN order #' . (int)$o['order_id'] . ' has been delivered';
        $intro   = 'Your order #' . (int)$o['order_id'] . ' has been delivered. We hope you love it!';
    } else {
        return false;
    }

    $items = '';
    foreach ($rows as $r) {
        $items .= '<li style="margin:0 0 6px;">' . $e($r['product_title']) . ' &times; ' . (int)$r['qty'] . '</li>';
    }
    $address = trim((string)($o['delivery_address'] ?? ''));

    $body = '<p style="margin:0 0 16px;">Hi ' . $e($name) . ',</p>
        <p style="margin:0 0 16px;">' . $intro . '</p>
        <ul style="margin:0 0 20px;padding-left:20px;">' . $items . '</ul>'
        . ($address !== '' ? '<p style="margin:0 0 20px;"><strong>Delivery address:</strong><br>' . nl2br($e($address)) . '</p>' : '')
        . ($status === 'delivered' ? '<p style="margin:0 0 16px;">Tell other shoppers what you think &ndash; open your order and click <strong>Rate this item</strong>.</p>' : '')
        . '<p style="margin:0 0 24px;">' . email_button($link, 'View your order') . '</p>';

    return send_shoppn_email(
        $o['delivery_email'] ?: $o['customer_email'], $name,
        $subject,
        email_layout($heading, $body),
        strip_tags(html_entity_decode($intro)) . " View your order: $link",
        ucfirst($status) . ' (order ' . (int)$o['order_id'] . ')'
    );
}

// Sent to admins when a sale pushes items to "running low" or "out of stock".
// $items = [['product_title'=>..., 'product_qty'=>..., 'stock_threshold'=>..., 'status'=>'low'|'out'], ...]
function send_low_stock_email($email, $name, array $items)
{
    $e    = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
    $link = site_url('views/admin/stock.php');

    $rows = '';
    foreach ($items as $i) {
        $label = $i['status'] === 'out' ? '<span style="color:#a33a2f;">Out of stock</span>' : '<span style="color:#b89b6a;">Running low</span>';
        $rows .= '<tr>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;">' . $e($i['product_title']) . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;text-align:center;">' . (int)$i['product_qty'] . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;text-align:center;">' . (int)$i['stock_threshold'] . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e5e0d6;text-align:right;">' . $label . '</td>'
            . '</tr>';
    }

    $body = '<p style="margin:0 0 16px;">Hi ' . $e($name ?: 'Admin') . ',</p>
        <p style="margin:0 0 16px;">A recent sale has left these items low or out of stock:</p>
        <table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;margin:0 0 24px;">
          <tr style="background:#f0ede6;">
            <th style="padding:10px;text-align:left;">Product</th>
            <th style="padding:10px;text-align:center;">In stock</th>
            <th style="padding:10px;text-align:center;">Out of stock at</th>
            <th style="padding:10px;text-align:right;">Status</th>
          </tr>' . $rows . '
        </table>
        <p style="margin:0 0 24px;">' . email_button($link, 'Restock now') . '</p>';

    $plain = "These items are low or out of stock:\n";
    foreach ($items as $i) $plain .= '- ' . $i['product_title'] . ': ' . (int)$i['product_qty'] . " left\n";

    return send_shoppn_email(
        $email, $name,
        'Low stock alert: ' . count($items) . ' item' . (count($items) === 1 ? '' : 's'),
        email_layout('Low stock alert', $body),
        $plain . "Restock: $link",
        'Low stock alert'
    );
}
