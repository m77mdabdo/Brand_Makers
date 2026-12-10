<?php

/*
 * Overrides the framework's English file for one reason: 'sent' and 'user'
 * say the same thing, so the reset form never reveals whether an address
 * belongs to an account.
 */
return [
    'reset' => 'Your password has been reset.',
    'sent' => 'If that address belongs to an account, a reset link is on its way.',
    'throttled' => 'Please wait before retrying.',
    'token' => 'This password reset link is invalid or has expired.',
    'user' => 'If that address belongs to an account, a reset link is on its way.',
];
