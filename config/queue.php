<?php

return [
    'default' => 'database',
    'connections' => ['database' => [
        'driver' => 'database', 'connection' => null, 'table' => 'jobs',
        'queue' => 'imports', 'retry_after' => 259200, 'after_commit' => true,
    ]],
    'failed' => ['driver' => 'null'],
];
