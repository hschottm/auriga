<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

use Doctrine\DBAL\Connection;

/** Searches broadcast song occurrences; their usage belongs to this particular broadcast. */
final class MusicSearch
{
    public const FIELDS = ['all', 'title', 'artist', 'album', 'year', 'labelcode'];
    // Same persisted songtype values used by ModuleBroadcast.
    public const TYPES = ['background' => 3, 'wonder' => 2, 'musicbox' => 1];

    public function __construct(private Connection $db) {}

    public function search(string $query, string $field = 'all', array $uses = [], int $page = 1, int $perPage = 10, string $sort = 'artist', string $direction = 'asc'): array
    {
        $query = trim($query);
        $perPage = in_array($perPage, SearchRequest::PAGE_SIZES, true) ? $perPage : 10;
        $uses = array_values(array_intersect(array_keys(self::TYPES), $uses));
        if (mb_strlen($query) > 200 || ($query === '' && !$uses)) return ['hits'=>[], 'totalHits'=>0, 'totalPages'=>0, 'page'=>1];
        $field = in_array($field, self::FIELDS, true) ? $field : 'all';
        $where = []; $parameters = [];
        if ($query !== '') {
            // Treat user-entered % and _ literally; use an explicit portable escape character.
            $term = '%'.strtr($query, ['!'=>'!!', '%'=>'!%', '_'=>'!_']).'%';
            $fields = $field === 'all' ? array_slice(self::FIELDS, 1) : [$field];
            $parts = [];
            foreach ($fields as $column) {
                $parts[] = "s.$column LIKE ? ESCAPE '!'";
                $parameters[] = $term;
            }
            $where[] = '('.implode(' OR ', $parts).')';
        }
        if ($uses) {
            $where[] = 's.songtype IN ('.implode(',', array_fill(0, count($uses), '?')).')';
            foreach ($uses as $use) $parameters[] = self::TYPES[$use];
        }
        $from = ' FROM tl_broadcast_song s JOIN tl_broadcast b ON b.id=s.pid JOIN tl_adventure a ON a.id=b.pid WHERE '.implode(' AND ', $where);
        $total = (int) $this->db->fetchOne('SELECT COUNT(*)'.$from, $parameters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $page));
        $direction = $direction === 'desc' ? 'DESC' : 'ASC';
        $columns = ['title'=>'s.title','artist'=>'s.artist','album'=>'s.album','year'=>'CAST(s.year AS SIGNED)','labelcode'=>'s.labelcode','usage'=>'s.songtype'];
        $order = $sort === 'broadcast'
            ? 'CAST(a.numbering AS SIGNED) '.$direction.', CAST(b.chapter AS SIGNED) '.$direction.', CAST(b.hour AS SIGNED) '.$direction
            : ($columns[$sort] ?? 's.artist').' '.$direction;
        $hits = $this->db->fetchAllAssociative('SELECT s.genres, (SELECT MAX(c.cover) FROM tl_song_cover c WHERE c.song=s.id) AS cover, s.id, s.title, s.artist, s.album, s.year, s.labelcode, s.songtype, b.`date`, b.chapter, b.hour, a.numbering AS adventure'.$from.' ORDER BY '.$order.', b.`date` DESC, s.id ASC LIMIT '.$perPage.' OFFSET '.(($page-1)*$perPage), $parameters);
        foreach ($hits as &$hit) {
            foreach (['title','artist','album','labelcode'] as $name) $hit[$name] = html_entity_decode((string) $hit[$name], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $hit['usage'] = array_search((int) $hit['songtype'], self::TYPES, true) ?: '';
            $hit['kind'] = 'music';
        }
        return ['hits'=>$hits, 'totalHits'=>$total, 'totalPages'=>$pages, 'page'=>$page];
    }
}
