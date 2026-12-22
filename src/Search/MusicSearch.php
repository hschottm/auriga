<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

use Hschottm\AurigaBundle\AurigaSearchEngine;
use Psr\Log\LoggerInterface;
use Doctrine\DBAL\Connection;

/** Searches broadcast song occurrences; their usage belongs to this particular broadcast. */
final class MusicSearch
{
    public const FIELDS = ['all', 'title', 'artist', 'album', 'year', 'labelcode'];
    // Same persisted songtype values used by ModuleBroadcast.
    public const TYPES = ['background' => 3, 'wonder' => 2, 'musicbox' => 1];

    public function __construct(private Connection $db, private ?AurigaSearchEngine $engine = null, private ?LoggerInterface $logger = null) {}

    public function search(string $query, string $field = 'all', array $uses = [], int $page = 1, int $perPage = 10, string $sort = 'artist', string $direction = 'asc'): array
    {
        $query = trim($query);
        $perPage = in_array($perPage, SearchRequest::PAGE_SIZES, true) ? $perPage : 10;
        $uses = array_values(array_intersect(array_keys(self::TYPES), $uses));
        if (mb_strlen($query) > 200 || ($query === '' && !$uses)) return ['hits'=>[], 'totalHits'=>0, 'totalPages'=>0, 'page'=>1];
        $field = in_array($field, self::FIELDS, true) ? $field : 'all';
        $sort = in_array($sort, SearchRequest::MUSIC_SORTS, true) ? $sort : 'artist';
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        if ($this->engine?->musicEnabled) {
            $options = MusicIndex::options($query, $field, $uses, $page, $perPage, $sort, $direction);
            try {
                $result = $this->engine->searchMusic($options);
            } catch (\RuntimeException|\Symfony\Contracts\HttpClient\Exception\ExceptionInterface $e) {
                $this->logger?->warning('Music index unavailable, using SQL.', ['exception'=>$e]);
            }
            if (isset($result)) {
                $ids = array_map('intval', array_column($result['hits'], 'id'));
                $rows = [];
                if ($ids) {
                    // Only load the current page. Never render deleted occurrences from stale index data.
                    $rows = $this->db->fetchAllAssociative(self::SELECT_ROWS.self::FROM_ROWS.' WHERE s.id IN ('.implode(',', $ids).')');
                    $rows = array_column($rows, null, 'id');
                }
                $hits = [];
                foreach ($ids as $id) if (isset($rows[$id])) $hits[] = $rows[$id];
                return self::page($hits, $result['totalHits'], max(1,$result['totalPages']), $result['page']);
            }
        }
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
        $from = self::FROM_ROWS.' WHERE '.implode(' AND ', $where);
        $total = (int) $this->db->fetchOne('SELECT COUNT(*)'.$from, $parameters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $page));
        $direction = $direction === 'desc' ? 'DESC' : 'ASC';
        $columns = ['title'=>'s.title','artist'=>'s.artist','album'=>'s.album','year'=>'CAST(s.year AS SIGNED)','labelcode'=>'s.labelcode','usage'=>'s.songtype'];
        $order = $sort === 'broadcast'
            ? 'CAST(a.numbering AS SIGNED) '.$direction.', CAST(b.chapter AS SIGNED) '.$direction.', CAST(b.hour AS SIGNED) '.$direction
            : ($columns[$sort] ?? 's.artist').' '.$direction;
        $hits = $this->db->fetchAllAssociative(self::SELECT_ROWS.$from.' ORDER BY '.$order.', b.`date` DESC, s.id ASC LIMIT '.$perPage.' OFFSET '.(($page-1)*$perPage), $parameters);
        return self::page($hits, $total, $pages, $page);
    }

    private const SELECT_ROWS = 'SELECT s.genres, (SELECT MAX(c.cover) FROM tl_song_cover c WHERE c.song=s.id) AS cover, s.id, s.title, s.artist, s.album, s.year, s.labelcode, s.songtype, b.`date`, b.chapter, b.hour, a.numbering AS adventure';
    private const FROM_ROWS = ' FROM tl_broadcast_song s JOIN tl_broadcast b ON b.id=s.pid JOIN tl_adventure a ON a.id=b.pid';

    private static function page(array $hits, int $total, int $pages, int $page): array
    {
        foreach ($hits as &$hit) {
            foreach (['title','artist','album','labelcode'] as $name) $hit[$name] = html_entity_decode((string) $hit[$name], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $hit['usage'] = array_search((int) $hit['songtype'], self::TYPES, true) ?: '';
            $hit['kind'] = 'music';
        }
        return ['hits'=>$hits, 'totalHits'=>$total, 'totalPages'=>$pages, 'page'=>$page];
    }
}
