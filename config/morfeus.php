<?php

return [
    'active_company_code' => env('MORFEUS_ACTIVE_COMPANY', 'company-1'),
    'open_receivable_statuses' => array_filter(explode(',', (string) env('MORFEUS_OPEN_RECEIVABLE_STATUSES', 'V'))),
    'sync_chunk_size' => (int) env('MORFEUS_SYNC_CHUNK_SIZE', 500),
];
