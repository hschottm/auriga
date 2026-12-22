<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle;

use Hschottm\AurigaBundle\Search\MusicIndex;
use Psr\Log\{LoggerInterface, NullLogger};
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Server-side Meilisearch integration. No API credentials or raw search HTML reach the browser. */
final class AurigaSearchEngine
{
    public function __construct(private HttpClientInterface $http, private string $url, private string $key, private string $index, private string $embedder = '', public readonly bool $musicEnabled = false, public readonly LoggerInterface $logger = new NullLogger())
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $index)) throw new \InvalidArgumentException('Invalid Auriga search index name.');
    }

    public function search(string $query, string $kind = '', int $adventure = 0, int $page = 1, int $perPage = 10, string $sort = 'relevance'): array
    {
        $query = trim($query);
        $perPage = in_array($perPage, Search\SearchRequest::PAGE_SIZES, true) ? $perPage : 10;
        if (mb_strlen($query) < 2 || mb_strlen($query) > 200) return ['hits'=>[], 'totalHits'=>0, 'totalPages'=>0];
        $filter = [];
        if (in_array($kind, ['story', 'lexicon'], true)) $filter[] = 'kind = "'.$kind.'"';
        if ($adventure > 0) $filter[] = 'adventure = '.$adventure;
        $options = ['q'=>$query, 'page'=>max(1,$page), 'hitsPerPage'=>$perPage,
            'attributesToRetrieve'=>['id','kind','recordId','date','title','adventure','chapter','hour','time','start','end','alias','anchor','text'],
            'attributesToCrop'=>['text:45'], 'cropMarker'=>'…', 'filter'=>$filter];
        if ($kind === 'story' && in_array($sort, ['adventure_asc','adventure_desc'], true)) {
            $direction = $sort === 'adventure_desc' ? 'desc' : 'asc';
            $options['sort'] = array_map(static fn($field) => $field.':'.$direction, ['adventure','chapter','hour','start','id']);
        }
        if ($this->embedder !== '') $options['hybrid'] = ['embedder'=>$this->embedder, 'semanticRatio'=>0.5];
        return $this->request('POST', '/indexes/'.$this->index.'/search', $options);
    }

    public function searchMusic(array $options): array
    {
        $path = '/indexes/'.$this->index.'_music/search';
        $result = $this->request('POST', $path, $options);
        $last = max(1, (int) $result['totalPages']);
        if ($options['page'] > $last) {
            $options['page'] = $last;
            $result = $this->request('POST', $path, $options);
        }
        return $result;
    }

    public function synchronizeMusic(array $documents, bool $dryRun = false): array
    {
        $music = clone $this;
        $music->index .= '_music';
        return $music->sync($documents, $dryRun, null, MusicIndex::SETTINGS, 1000);
    }

    /** Caller holds the index lock. Read hashes from the actual backend, so retries recover after failures. */
    public function synchronize(array $documents, bool $dryRun = false, ?callable $progress = null): array
    {
        // Do not touch embedders: a future explicitly configured semantic setup survives ordinary indexing.
        $settings = ['searchableAttributes'=>['title','text'], 'filterableAttributes'=>['kind','adventure'],
            'sortableAttributes'=>['adventure','chapter','hour','start','id'],
            'rankingRules'=>['sort','words','typo','proximity','attribute','exactness']];
        return $this->sync($documents, $dryRun, $progress, $settings, 100);
    }

    private function sync(array $documents, bool $dryRun, ?callable $progress, array $settings, int $batchSize): array
    {
        $existing = [];
        $exists = $this->request('GET', '/indexes/'.$this->index, null, true) !== null;
        if ($exists) {
            for ($offset=0;;$offset+=1000) {
                $page = $this->request('GET', '/indexes/'.$this->index.'/documents?limit=1000&offset='.$offset.'&fields=id,hash');
                foreach ($page['results'] as $row) $existing[$row['id']] = $row['hash'] ?? '';
                if (count($page['results']) < 1000) break;
            }
        }
        $changed = []; $unchanged = 0; $seen = [];
        foreach ($documents as $doc) {
            if (isset($seen[$doc['id']])) throw new \RuntimeException('Duplicate search document ID.');
            $seen[$doc['id']] = true;
            if (($existing[$doc['id']] ?? null) === $doc['hash']) ++$unchanged;
            else $changed[] = $doc;
            unset($existing[$doc['id']]);
        }
        $summary = ['documents'=>count($documents), 'updated'=>count($changed), 'unchanged'=>$unchanged, 'deleted'=>count($existing)];
        if ($dryRun) return $summary;
        if (!$exists) $this->wait($this->request('POST', '/indexes', ['uid'=>$this->index,'primaryKey'=>'id']));
        $settings['displayedAttributes'] = ['*'];
        $settings['pagination'] = ['maxTotalHits'=>max(1, count($documents))];
        $current = $this->request('GET', '/indexes/'.$this->index.'/settings');
        $delta = [];
        foreach ($settings as $name=>$value) if (($current[$name] ?? null) !== $value) $delta[$name] = $value;
        if ($delta) $this->wait($this->request('PATCH', '/indexes/'.$this->index.'/settings', $delta));
        foreach (array_chunk($changed,$batchSize) as $batch) {
            $this->wait($this->request('POST', '/indexes/'.$this->index.'/documents', $batch));
            if ($progress) $progress(count($batch));
        }
        // Only prune after every source was read and every update succeeded.
        foreach (array_chunk(array_keys($existing),100) as $ids) $this->wait($this->request('POST', '/indexes/'.$this->index.'/documents/delete-batch', $ids));
        return $summary;
    }

    private function request(string $method, string $path, ?array $data = null, bool $missingAllowed = false): ?array
    {
        if (!preg_match('~^https?://~i', $this->url) || $this->key === '') throw new \RuntimeException('Auriga search is not configured.');
        $options = ['headers'=>['Authorization'=>'Bearer '.$this->key], 'timeout'=>10, 'max_duration'=>30];
        if ($data !== null) $options['json'] = $data;
        $response = $this->http->request($method, rtrim($this->url,'/').$path, $options);
        $status = $response->getStatusCode();
        if ($missingAllowed && $status === 404) return null;
        if ($status < 200 || $status >= 300) throw new \RuntimeException('Meilisearch request failed (HTTP '.$status.').');
        return $response->toArray(false);
    }

    private function wait(array $task): void
    {
        $id = $task['taskUid'] ?? null;
        if (!is_int($id)) throw new \RuntimeException('Meilisearch did not return a task ID.');
        $deadline = microtime(true)+300;
        do {
            $result = $this->request('GET', '/tasks/'.$id);
            if ($result['status'] === 'succeeded') return;
            if (in_array($result['status'], ['failed','canceled'],true)) throw new \RuntimeException('Meilisearch task '.$id.' failed: '.($result['error']['code'] ?? $result['status']));
            usleep(200000);
        } while (microtime(true) < $deadline);
        throw new \RuntimeException('Meilisearch task '.$id.' timed out; inspect tasks before retrying.');
    }
}
