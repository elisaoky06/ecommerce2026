<?php
require_once __DIR__ . '/../settings/core.php';
Auth::requireAdmin();

$messages = new ContactMessage();
$filter = input_str($_GET, 'filter') === 'unread' ? 'unread' : '';
$openId = input_int($_GET, 'open');

// Opening a message marks it as read.
if ($openId && ($m = $messages->find($openId)) && !(int) $m['is_read']) {
    $messages->setRead($openId, true);
}

view('admin/messages', [
    'title'    => 'Messages',
    'section'  => 'messages',
    'filter'   => $filter,
    'rows'     => $messages->all($filter),
    'openId'   => $openId,
    'unread'   => $messages->countUnread(),
]);
