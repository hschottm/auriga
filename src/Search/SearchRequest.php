<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

/** Validated GET state shared by form, group links, filters and pagination. */
final class SearchRequest
{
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
        $legacy = !array_key_exists('aq', $input) && array_key_exists('search', $input);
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

    public function url(string $base, array $changes = []): string
    {
        $state = array_replace(['aq'=>$this->query, 'as'=>$this->scope, 'ak'=>$this->kind, 'af'=>$this->field, 'au'=>$this->uses, 'aa'=>$this->adventure ?: '', 'ap'=>$this->page], $changes);
        return $base.(str_contains($base, '?') ? '&' : '?').http_build_query($state, '', '&', PHP_QUERY_RFC3986);
    }
}
