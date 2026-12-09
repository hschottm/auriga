<?php

declare(strict_types=1);

namespace Hschottm\AurigaBundle;

final class SpotifyLinks
{
    public static function registerAssets(): void
    {
        $GLOBALS['TL_CSS']['auriga_spotify'] = 'bundles/hschottmauriga/css/spotify-links.css|static';
        $GLOBALS['TL_JAVASCRIPT']['auriga_spotify'] = 'bundles/hschottmauriga/js/spotify-links.js|static';
    }
}
