<?php

return ['admin_email' => env('ADMIN_EMAIL'), 'yupoo_url' => env('YUPOO_URL', 'https://lagnzi.x.yupoo.com/albums?tab=gallery'), 'sync_pages' => max(1, min(100, (int) env('YUPOO_MAX_PAGES', 10))), 'sync_delay_ms' => (int) env('YUPOO_DELAY_MS', 500), 'sync_albums' => max(1, min(10000, (int) env('YUPOO_MAX_ALBUMS', 50))), 'sync_seconds' => 600, 'sync_enabled' => (bool) env('YUPOO_SCHEDULE_ENABLED', false), 'ufs' => explode(',', 'AC,AL,AP,AM,BA,CE,DF,ES,GO,MA,MT,MS,MG,PA,PB,PR,PE,PI,RJ,RN,RS,RO,RR,SC,SP,SE,TO')];
