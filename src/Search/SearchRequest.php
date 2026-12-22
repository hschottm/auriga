<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

/** Validated GET state shared by form, group links, filters and pagination. */
final class SearchRequest
{
    public const PAGE_SIZES = [10, 20, 50, 100, 1000];
    public const MUSIC_SORTS = ['title','artist','album','year','labelcode','broadcast','usage'];
    public const STORY_SORTS = ['relevance','adventure_asc','adventure_desc'];
    public string $musicSort;
    public string $musicDirection;
    public string $storySort;
    public int $perPage;
    public string $query;
    public string $scope;
    public string $kind;
    public string $field;
    public array $uses;
    public int $adventure;
    public int $page;

    public function __construct(array $input)
    {
        $get = static fn(string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $this->musicSort = in_array($get('ams'), self::MUSIC_SORTS, true) ? $get('ams') : 'artist';
        $this->musicDirection = $get('amd') === 'desc' ? 'desc' : 'asc';
        $this->storySort = in_array($get('ats'), self::STORY_SORTS, true) ? $get('ats') : 'relevance';
        $legacy = !array_key_exists('aq', $input) && array_key_exists('search', $input);
        $size = (int) $get(array_key_exists('ar', $input) ? 'ar' : 'results');
        $this->perPage = in_array($size, self::PAGE_SIZES, true) ? $size : 10;
        $this->query = trim($get($legacy ? 'search' : 'aq'));
        $this->kind = in_array($get('ak'), ['story','lexicon'], true) ? $get('ak') : '';
        $scope = $get('as');
        $this->scope = in_array($scope, ['all','music','text'], true) ? $scope : ($legacy ? 'music' : ($this->kind ? 'text' : 'all'));
        $field = $get($legacy ? 'field' : 'af');
        $this->field = in_array($field, MusicSearch::FIELDS, true) ? $field : 'all';
        $uses = is_array($input['au'] ?? null) ? $input['au'] : [];
        $this->uses = array_values(array_intersect(array_keys(MusicSearch::TYPES), array_filter($uses, 'is_string')));
        $this->adventure = max(0, min(9999, (int) $get('aa')));
        $this->page = max(1, min(100000, (int) $get($legacy ? 'page' : 'ap')));
    }

    /** Complete links/forms are independent of remembered filters, including unchecked boxes. */
    public static function remembered(array $input, array $saved): self
    {
        if (($input['areset'] ?? null) === '1') {
            return new self(['aq'=>$input['aq'] ?? '']);
        }
        // Page size is a display preference, including for links from broadcast/song pages.
        // Those links specify a search but usually do not include a result count.
        if (!array_key_exists('ar', $input) && !array_key_exists('results', $input) && array_key_exists('ar', $saved)) {
            $input['ar'] = $saved['ar'];
        }
        $complete = array_key_exists('av', $input) || array_key_exists('search', $input)
            || array_key_exists('as', $input) || array_key_exists('ak', $input);
        return new self($complete ? $input : array_replace($saved, $input));
    }

    public function preferences(): array
    {
        return ['as'=>$this->scope, 'ak'=>$this->kind, 'af'=>$this->field, 'au'=>$this->uses,
            'aa'=>$this->adventure, 'ar'=>$this->perPage, 'ams'=>$this->musicSort, 'amd'=>$this->musicDirection, 'ats'=>$this->storySort];
    }

    public function parameters(array $changes = []): array
    {
        return array_replace(['av'=>1, 'aq'=>$this->query, 'as'=>$this->scope, 'ak'=>$this->kind, 'af'=>$this->field, 'au'=>$this->uses, 'aa'=>$this->adventure ?: '', 'ap'=>$this->page, 'ar'=>$this->perPage, 'ams'=>$this->musicSort, 'amd'=>$this->musicDirection, 'ats'=>$this->storySort], $changes);
    }

    public function url(string $base, array $changes = []): string
    {
        $state = $this->parameters($changes);
        return $base.(str_contains($base, '?') ? '&' : '?').http_build_query($state, '', '&', PHP_QUERY_RFC3986);
    }
}
