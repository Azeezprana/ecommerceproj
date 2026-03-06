<?php

$urls = [
    'https://nrtcfresh.pranago.com/admin/auto-sync-discounts',
    // 'https://petrichorstore.com/admin/auto-sync-discounts'
    // 'https://yourdomain.com/api/notify-users',
    // 'https://yourdomain.com/clear-cache'
];

foreach ($urls as $url) {
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Timeout after 30 seconds

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // Log the result
    file_put_contents('cron-hit-log.txt', "[" . date('Y-m-d H:i:s') . "] $url => $httpCode\n", FILE_APPEND);

    curl_close($ch);
}

echo "URLs hit successfully.\n";
