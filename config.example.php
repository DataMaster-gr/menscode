<?php
/**
 * Template for the contact form settings. Placeholders only: never put real values in this file.
 *
 * 1. Copy it to the server as  menscode-config.php  ONE LEVEL ABOVE the web root,
 *    e.g. /home/<account>/menscode-config.php when the site is in /home/<account>/public_html/.
 * 2. Fill in the real values there. The real file is git-ignored and must never be committed.
 */
return [
    // SMTP account that sends the e-mails (a mailbox on the site's domain is best for deliverability)
    'smtp_host'   => 'mail.example.com',
    'smtp_port'   => 465,              // 465 = SSL, 587 = STARTTLS
    'smtp_secure' => 'ssl',            // 'ssl' (465), 'tls' (587, STARTTLS) or 'none' (local relay only)
    'smtp_user'   => 'no-reply@example.com',
    'smtp_pass'   => 'CHANGE-ME',

    // Sender and recipient
    'from_email'  => 'no-reply@example.com',    // usually the same as smtp_user
    'from_name'   => "MEN'S CODE",
    'to_email'    => 'inbox@example.com',       // where the messages arrive

    // Long random string, used to sign the form's start time and hash IPs for the rate limit.
    // Create one with:  php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
    'secret'      => 'CHANGE-ME-TO-A-LONG-RANDOM-STRING',

    // Optional
    'site_name'   => "MEN'S CODE",
    'subject'     => 'Νέο μήνυμα από τη φόρμα',
    // Other origins allowed to post (the site's own domain is always allowed), e.g. 'https://www.example.com'
    'allowed_origins' => [],
];
