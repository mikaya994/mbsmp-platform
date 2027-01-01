<?php

return [
    // Legacy flag from the public-demo build. Production deployments keep this off (false).
    'enabled' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
];
