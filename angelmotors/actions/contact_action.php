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

$back = 'views/contact.php#message';

// Spam trap: bots fill every field, people never see this one. Pretend it worked.
if (input_str($_POST, 'website') !== '') {
    flash('success', 'Thanks! Your message has been sent.');
    redirect('views/contact.php');
}

$v = new Validator($_POST);
$v->required('name', 'Name')->length('name', 'Name', 2, 120)->name('name', 'Name')
  ->required('email', 'Email')->email('email')
  ->ghanaPhone('phone')
  ->required('message', 'Message')->length('message', 'Message', 10, 2000);
if (empty($_POST['consent'])) {
    $v->add('consent', 'Please tick the box so we can reply to you.');
}

$messages = new ContactMessage();
$ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
if (!$v->fails() && $messages->recentFrom($ipHash) >= 5) {
    $v->add('message', "You've sent several messages recently. Please call or WhatsApp us instead.");
}

if ($v->fails()) {
    remember_input($_POST);
    set_errors($v->errors());
    redirect($back);
}

$phone = $v->value('phone') === '' ? null : Validator::normalisePhone($v->value('phone'));
$messages->create($v->value('name'), strtolower($v->value('email')), $phone, $v->value('message'), Auth::id(), $ipHash);

clear_old_input();
flash('success', 'Thanks, ' . explode(' ', $v->value('name'))[0] . '! Your message has been sent and we\'ll get back to you soon.');
redirect('views/contact.php');
