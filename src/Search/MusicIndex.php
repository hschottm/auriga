<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

use Doctrine\DBAL\Connection;

/** One searchable occurrence per broadcast song. Covers and genres stay in Contao. */
final class MusicIndex
{
    public const SETTINGS = [
        'searchableAttributes'=>['title','artist','album','year','labelcode'],
        'filterableAttributes'=>['songtype'],
        'sortableAttributes'=>['title','artist','album','yearNumber','labelcode','songtype','adventure','chapter','hour','date','id'],
        'rankingRules'=>['sort','words','typo','proximity','attribute','exactness'],
    ];

    public static function documents(Connection $db): array
    {
        $rows = $db->iterateAssociative('SELECT s.id, s.title, s.artist, s.album, s.year, s.labelcode, s.songtype,
            b.`date`, b.chapter, b.hour, a.numbering AS adventure
            FROM tl_broadcast_song s JOIN tl_broadcast b ON b.id=s.pid JOIN tl_adventure a ON a.id=b.pid');
        $documents = [];
        foreach ($rows as $row) {
            foreach (['id','songtype','date','chapter','hour','adventure'] as $name) {
                $row[$name] = (int) $row[$name];
            }
            foreach (self::SETTINGS['searchableAttributes'] as $name) {
                $row[$name] = html_entity_decode((string) $row[$name], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $row['yearNumber'] = (int) $row['year'];
            $row['hash'] = hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
            $documents[] = $row;
        }
        return $documents;
    }

    /** Inputs are normalized by MusicSearch. Never interpolate user text into a filter. */
    public static function options(string $query, string $field, array $uses, int $page, int $size, string $sort, string $direction): array
    {
        $columns = match ($sort) {
            'broadcast'=>['adventure','chapter','hour'],
            'usage'=>['songtype'],
            'year'=>['yearNumber'],
            default=>[$sort],
        };
        $options = [
            'q'=>$query, 'page'=>max(1,$page), 'hitsPerPage'=>$size,
            'matchingStrategy'=>'all', 'attributesToRetrieve'=>['id'],
            'sort'=>[...array_map(static fn($column)=>$column.':'.$direction, $columns), 'date:desc', 'id:asc'],
        ];
        if ($field !== 'all') $options['attributesToSearchOn'] = [$field];
        if ($uses) {
            $types = array_map(static fn($use)=>MusicSearch::TYPES[$use], $uses);
            $options['filter'] = 'songtype IN ['.implode(',', $types).']';
        }
        return $options;
    }
}
