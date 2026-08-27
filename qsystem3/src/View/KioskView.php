<?php

declare(strict_types=1);

namespace QSystem3\View;

use QSystem3\Security\Escaper;

final class KioskView
{
    public function page(array $location): string
    {
        $code = rawurlencode((string)$location['location_code']);
        return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Patient Queue · ' . Escaper::html((string)$location['display_name']) . '</title>'
            . '<link rel="stylesheet" href="/qsystem3/public/assets/kiosk.css"></head><body>'
            . '<header><div><p class="eyebrow">Patient queue</p><h1>' . Escaper::html((string)$location['display_name']) . '</h1></div>'
            . '<button id="enable-chime" type="button">Enable Chime</button></header>'
            . '<main><section class="calling"><h2>Now Calling</h2><div id="calling-list" class="calling-grid"><p class="empty">Please wait for your number.</p></div></section>'
            . '<section class="queue"><h2>Queue Status</h2><div id="queue-list" class="queue-grid"><p class="empty">Loading queue…</p></div></section></main>'
            . '<footer><span id="connection-status" role="status">Connecting…</span><time id="clock"></time></footer>'
            . '<script src="/qsystem3/public/assets/kiosk.js" data-endpoint="/qsystem3/' . $code . '/kiosk/data" defer></script>'
            . '</body></html>';
    }
}
