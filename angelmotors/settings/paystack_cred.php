<?php
// Paystack secret key (same idea as db_cred.php / mail_cred.php).
// Paste a key from dashboard.paystack.com -> Settings -> API Keys & Webhooks:
//   sk_test_...  test mode: checkout works with Paystack's test cards, no real money moves
//   sk_live_...  real payments (only once the Paystack account is activated)
// This file holds a secret: it is git-ignored, never commit it.

const PAYSTACK_SECRET_KEY = 'sk_test_6eb530737c16d80b5c039936b8c555bc648b5e2f';
