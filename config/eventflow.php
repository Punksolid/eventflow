<?php

return [
    'routing' => [
        'high_score_threshold' => 70,
        'medium_score_threshold' => 30,
    ],
    'queues' => [
        'pipeline' => 'pipeline',
        'priority' => 'priority',
        'standard' => 'standard',
        'batch' => 'batch',
    ],
];
