<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
// Logout is POST + CSRF so another site cannot log users out with a link or image.
require_once __DIR__ . '/../settings/core.php';
require_post();
csrf_verify();

Auth::logout();
flash('success', 'You have been logged out.');
redirect(login_gate_enabled() ? 'views/login.php' : 'index.php');
