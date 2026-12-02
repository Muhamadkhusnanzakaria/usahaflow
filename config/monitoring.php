<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Scheduler heartbeat
    |--------------------------------------------------------------------------
    |
    | A scheduled command writes a timestamp every five minutes. The health
    | command fails when the heartbeat is missing or older than this window,
    | which catches a scheduler that silently stopped running.
    |
    */

    'heartbeat' => [
        'key' => 'monitoring.scheduler_heartbeat',
        'max_age_minutes' => max(1, (int) env('MONITORING_HEARTBEAT_MAX_AGE_MINUTES', 90)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue backlog
    |--------------------------------------------------------------------------
    |
    | Pending jobs above this threshold mark the queue check as unhealthy.
    | Failed jobs are reported separately as a warning in the command output.
    |
    */

    'queue' => [
        'backlog_threshold' => max(1, (int) env('MONITORING_QUEUE_BACKLOG_THRESHOLD', 1000)),
    ],

];
