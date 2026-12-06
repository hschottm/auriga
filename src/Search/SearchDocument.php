<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

use Hschottm\AurigaBundle\{StoryMarkdown, StoryTranscript};

final class SearchDocument
{
    public static function plain(string $markdown): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(StoryMarkdown::render($markdown)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    /** Keep the same narrative selection as the broadcast page, never songs or transcription notes. */
    public static function story(string $markdown, array $metadata, string $sourceKey): array
    {
        $text = StoryTranscript::extract($markdown);
        preg_match_all('/^### ([^\n]+)\n(.*?)(?=^### |\z)/msu', $text, $matches, PREG_SET_ORDER);
        $documents = [];
        foreach ($matches as $i => $match) {
            $range = preg_split('/\s*[–—-]\s*/u', trim($match[1]));
            $start = self::seconds($range[0]);
            $end = isset($range[1]) ? self::seconds($range[1]) : null;
            $body = self::plain($match[2]);
            if ($start === null || ($end !== null && $end <= $start) || $body === '') continue;
            $documents[] = self::make($metadata + [
                'id' => 's_'.hash('sha256', $sourceKey.'|'.$i), 'kind' => 'story',
                'anchor' => 'auriga-story-'.$metadata['recordId'].'-'.substr(hash('sha256',$sourceKey),0,12).'-'.$start,
                'text' => $body, 'start' => $start, 'end' => $end,
                'time' => self::time($start).($end !== null ? '–'.self::time($end) : ''),
            ]);
        }
        return $documents;
    }

    public static function lexicon(string $markdown, array $metadata): array
    {
        // Sources are evidence for the article, not article content to match.
        $markdown = preg_split('/^#{1,6}\s+Quellen\s*$/mu', $markdown, 2)[0];
        $parts = preg_split('/(?=^#{1,6}\s)/mu', $markdown) ?: [];
        $documents = [];
        foreach ($parts as $i => $part) {
            $body = self::plain($part);
            if ($body === '') continue;
            $documents[] = self::make($metadata + ['id' => 'l_'.$metadata['recordId'].'_'.$i,
                'kind' => 'lexicon', 'anchor' => '', 'text' => $body, 'start' => null, 'end' => null, 'time' => '']);
        }
        return $documents;
    }

    private static function make(array $document): array
    {
        // Hash also changes on renames and reassignment; schema changes require a new version here.
        $document['hash'] = hash('sha256', '1|'.json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        return $document;
    }

    private static function seconds(string $value): ?int
    {
        if (!preg_match('/^\d{2,}:[0-5]\d(?::[0-5]\d)?$/D', $value)) return null;
        $parts = array_map('intval', explode(':', $value));
        return count($parts) === 3 ? $parts[0]*3600+$parts[1]*60+$parts[2] : $parts[0]*60+$parts[1];
    }
    private static function time(int $s): string { return sprintf('%02d:%02d', intdiv($s, 60), $s%60); }
}
