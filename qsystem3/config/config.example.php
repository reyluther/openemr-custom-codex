<?php

declare(strict_types=1);

return [
    // OpenEMR owns the database connection and active site configuration.
    'site' => 'default',
    'base_path' => null,
    'languages' => ['en', 'fil', 'ilo'],
    'priority_weights' => [
        'lab_xray_returned' => 3,
        'senior' => 2,
        'regular' => 1,
    ],
    'maximum_wait_seconds' => 3600,
    'aging_step_seconds' => 900,
    'acl' => [
        'section' => 'qsystem3',
        'staff_access' => 'access',
        'provider_queue' => 'provider_queue',
        'secretary' => 'secretary',
        'audit' => 'audit',
    ],
];
