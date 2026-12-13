<?php
// Email login. Emails are sent through this Gmail account with PHPMailer.
//
// MAIL_USER       the Gmail address that sends the emails
// MAIL_PASS       its 16-letter APP PASSWORD (not the normal Gmail password):
//                   1. myaccount.google.com > Security > turn on 2-Step Verification
//                   2. myaccount.google.com/apppasswords > name it "AngelMotors" > Create
//                   3. paste the 16 letters between the quotes below
// MAIL_FROM_NAME  the name customers see in their inbox instead of the address
//
// While MAIL_PASS is empty, emails are only saved as files (nothing is sent).
// On XAMPP emails are only saved to storage/mail/ (Avast blocks Gmail on this PC);
// set MAIL_SEND_LOCALLY to true to send for real from XAMPP too.
// This file holds a password: it is git-ignored, never commit it.

const MAIL_USER = 'elisanokyere@gmail.com';
const MAIL_PASS = '';
const MAIL_FROM_NAME = 'AngelMotors';
const MAIL_SEND_LOCALLY = false;
