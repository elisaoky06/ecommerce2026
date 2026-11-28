<?php
require_once __DIR__ . '/settings/core.php';

$data = (new ShopController())->index($_GET);
view('shop/index', $data + ['nav' => 'shop']);
