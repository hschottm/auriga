<?php

declare(strict_types=1);

namespace Hschottm\AurigaBundle;

/** Keep the database ordering inside each alphabetical section. */
final class LexiconSections
{
    public static function build(array $entries, string $layout): array
    {
        if (!in_array($layout, ['letters', 'ranges'], true)) return [];
        $sections = [];
        $step = $layout === 'letters' ? 1 : 4;
        for ($i = 0; $i < ($layout === 'ranges' ? 24 : 26); $i += $step) {
            $first = chr(65 + $i);
            $last = chr(65 + ($layout === 'ranges' && $i === 20 ? 25 : min($i + $step - 1, 25)));
            $sections[$i] = ['title' => $step === 1 ? $first : $first.'–'.$last, 'entries' => []];
        }
        foreach ($entries as $entry) {
            $initial = mb_substr(mb_strtoupper(trim($entry['term']), 'UTF-8'), 0, 1, 'UTF-8');
            $initial = transliterator_transliterate('Any-Latin; Latin-ASCII', $initial);
            $index = preg_match('/^[A-Z]$/D', $initial) ? intdiv(ord($initial) - 65, $step) * $step : 26;
            if ($layout === 'ranges' && $index === 24) $index = 20;
            if (!isset($sections[$index])) $sections[$index] = ['title' => '#', 'entries' => []];
            $sections[$index]['entries'][] = $entry;
        }
        return array_values($sections);
    }
}
