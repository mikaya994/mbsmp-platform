<?php

return [
    // Public demo mode: shows the DEMO MODE label, public demo page and one-click demo logins.
    'enabled' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
];
