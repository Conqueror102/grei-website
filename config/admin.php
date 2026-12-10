<?php

return [
    'enabled' => (bool) env('GREI_ADMIN_ENABLED', in_array(env('APP_ENV'), ['local', 'testing'], true)),
    'idle_seconds' => 1800,
    'session_seconds' => 28800,
    'invitation_hours' => 48,
];
