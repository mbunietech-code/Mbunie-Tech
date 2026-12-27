<?php

return [
    // Must new website accounts confirm their email before signing in?
    // Leave unset to switch this on automatically once a real mailer is configured.
    'require_email_verification' => env('REQUIRE_EMAIL_VERIFICATION'),
];
