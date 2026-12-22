<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle;

use Contao\{BackendTemplate, Input, PageModel, System};
use Hschottm\AurigaBundle\Search\{MusicSearch, SearchRequest};

final class ModuleSearch extends ModulePTW
{
    protected $strTemplate = 'mod_auriga_search';

    public function generate()
    {
        if ($this->isBackendRequest()) {
            $template = new BackendTemplate('be_wildcard');
            $template->wildcard = '### AURIGA SUCHE ###';
            $template->title = $this->headline;
            return $template->parse();
        }
        $GLOBALS['TL_CSS']['auriga_search'] = 'bundles/hschottmauriga/css/search.css|static';
        return parent::generate();
    }

    protected function compile()
    {
        \Hschottm\AurigaBundle\SpotifyLinks::registerAssets();
        global $objPage;
        $objPage->cache = 0;
        $objPage->clientCache = 0;
        $this->loadLanguageFile('auriga_search');
        $labels = $GLOBALS['TL_LANG']['auriga_search'];
        $input = [];
        foreach (['aq','as','ak','af','au','aa','ap','search','field','page','ar','results','av','areset','ams','amd','ats'] as $name) {
            if (Input::get($name) !== null) $input[$name] = Input::get($name);
        }
        $session = $this->session();
        $preferenceKey = 'auriga_search_filters_'.$this->id;
        $saved = $session->get($preferenceKey, []);
        $state = SearchRequest::remembered($input, is_array($saved) ? $saved : []);
        if (($input['areset'] ?? null) === '1') $session->remove($preferenceKey);
        else $session->set($preferenceKey, $state->preferences());
        $base = $objPage->getFrontendUrl();
        $musicHeaders = [];
        foreach (SearchRequest::MUSIC_SORTS as $field) {
            $active = $state->musicSort === $field;
            $sort = ['as'=>'music','ams'=>$field,'amd'=>$active && $state->musicDirection === 'asc' ? 'desc' : 'asc','ap'=>1];
            $musicHeaders[$field] = [
                'url'=>$state->url($base, $sort),
                'parameters'=>$state->parameters($sort),
                'aria'=>$active ? ($state->musicDirection === 'asc' ? 'ascending' : 'descending') : 'none',
                'arrow'=>$active ? ($state->musicDirection === 'asc' ? '↑' : '↓') : '↕',
            ];
        }
        $chips = [];
        if ($state->scope !== 'text') {
            foreach ($state->uses as $use) $chips[] = ['label'=>$labels[$use], 'url'=>$state->url($base, ['au'=>array_values(array_diff($state->uses, [$use])), 'ap'=>1])];
            if ($state->field !== 'all') $chips[] = ['label'=>$labels['field'].': '.$labels[$state->field], 'url'=>$state->url($base, ['af'=>'all','ap'=>1])];
        }
        if ($state->scope !== 'music') {
            if ($state->kind) $chips[] = ['label'=>$labels[$state->kind], 'url'=>$state->url($base, ['ak'=>'','ap'=>1])];
            if ($state->adventure) $chips[] = ['label'=>$labels['adventureShort'].' '.$state->adventure, 'url'=>$state->url($base, ['aa'=>'','ap'=>1])];
        }
        $searched = $state->query !== '' || ($state->scope !== 'text' && $state->uses);
        $this->Template->setData(array_merge($this->Template->getData(), [
            'searchId'=>'auriga-search-'.$this->id, 'labels'=>$labels, 'query'=>$state->query,
            'scope'=>$state->scope, 'kind'=>$state->kind, 'field'=>$state->field, 'uses'=>$state->uses, 'adventure'=>$state->adventure,
            'musicHeaders'=>$musicHeaders, 'musicSort'=>$state->musicSort, 'musicDirection'=>$state->musicDirection, 'storySort'=>$state->storySort, 'storySorts'=>SearchRequest::STORY_SORTS,
            'perPage'=>$state->perPage, 'pageSizes'=>SearchRequest::PAGE_SIZES,
            'fields'=>MusicSearch::FIELDS, 'usages'=>array_keys(MusicSearch::TYPES), 'chips'=>$chips,
            'action'=>$base, 'searched'=>(bool)$searched, 'error'=>'', 'groups'=>[],
        ]));
        if (!$searched) return;
        if ($state->query !== '' && (mb_strlen($state->query)<2 || mb_strlen($state->query)>200)) {
            $this->Template->error = $labels['length'];
            return;
        }
        $container = System::getContainer();
        $db = $container->get('database_connection');
        $routes = new BroadcastRoutes($db);
        $groups = [];
        $kinds = $state->scope === 'music' ? ['music'] : ($state->scope === 'text' ? [] : ['music']);
        if ($state->scope !== 'music' && $state->query !== '') {
            array_push($kinds, ...($state->kind ? [$state->kind] : ['story','lexicon']));
        }
        foreach ($kinds as $kind) {
            $group = ['kind'=>$kind, 'title'=>$labels[$kind], 'results'=>[], 'total'=>0, 'error'=>'', 'more'=>'', 'previous'=>'', 'next'=>''];
            $preview = $state->scope === 'all' || ($state->scope === 'text' && $state->kind === '');
            $page = $preview ? 1 : $state->page;
            $changes = ['as'=>$kind === 'music' ? 'music' : 'text', 'ak'=>$kind === 'music' ? $state->kind : $kind];
            try {
                // Optional song page: broadcast links also make music results usable on existing modules.
                $target = $this->publicPage($kind === 'lexicon' ? $this->jumpTo_lexicon : $this->jumpTo_broadcast);
                if (!$target) throw new \RuntimeException('Missing or non-public search target page for '.$kind);
                if ($kind === 'music') {
                    $result = (new MusicSearch($db, $container->get(AurigaSearchEngine::class), $container->get('logger')))->search($state->query, $state->field, $state->uses, $page, $preview ? 10 : $state->perPage, $state->musicSort, $state->musicDirection);
                    $page = $result['page'];
                    $songPage = $this->publicPage($this->jumpTo_song);
                    $genres = $db->fetchAllKeyValue('SELECT id, name FROM tl_genre');
                } else {
                    $result = $container->get(AurigaSearchEngine::class)->search($state->query, $kind, $kind === 'story' ? $state->adventure : 0, $page, $preview ? 10 : $state->perPage, $state->storySort);
                }
                foreach ($result['hits'] ?? [] as $hit) {
                    if ($kind === 'music') {
                        $hit['broadcastUrl'] = $target->getFrontendUrl('/broadcast/'.rawurlencode($routes->alias($hit['date'])));
                        $hit['url'] = $songPage ? $songPage->getFrontendUrl('/song/'.(int)$hit['id']) : $hit['broadcastUrl'];
                        $hit['coverUrl'] = !empty($hit['cover']) ? $this->getCovername($hit['cover']) : '';
                        $hit['coverUrl'] = $hit['coverUrl'] ?: 'bundles/hschottmauriga/images/cover-placeholder.svg';
                        $hit['genreNames'] = [];
                        foreach (\Contao\StringUtil::deserialize($hit['genres'], true) as $genre) {
                            if (is_scalar($genre) && isset($genres[$genre])) $hit['genreNames'][] = $genres[$genre];
                        }
                        foreach (['title','artist','album','year','labelcode'] as $field) {
                            $hit[$field.'Url'] = $state->url($base, ['aq'=>(string)$hit[$field], 'as'=>'music', 'af'=>$field, 'au'=>[], 'ap'=>1]);
                        }
                        $hit['usageUrl'] = $state->url($base, ['aq'=>'', 'as'=>'music', 'af'=>'all', 'au'=>[$hit['usage']], 'ap'=>1]);

                    } elseif ($kind === 'lexicon') {
                        $record = $db->fetchAssociative("SELECT alias FROM tl_auriga_lexicon WHERE id=? AND published='1'", [(int)$hit['recordId']]);
                        if (!$record || !$record['alias']) continue;
                        $hit['url'] = $target->getFrontendUrl('/lexicon/'.rawurlencode($record['alias']));
                    } else {
                        $record = $db->fetchAssociative('SELECT `date` FROM tl_broadcast WHERE id=?', [(int)$hit['recordId']]);
                        if (!$record) continue;
                        $hit['url'] = $target->getFrontendUrl('/broadcast/'.rawurlencode($routes->alias($record['date']))).'#'.rawurlencode((string)($hit['anchor'] ?? 'auriga-story-'.(int)$hit['recordId']));
                    }
                    if ($kind !== 'music') $hit['snippet'] = $hit['_formatted']['text'] ?? mb_substr($hit['text'] ?? '',0,320);
                    $group['results'][] = $hit;
                }
                $group['total'] = (int)($result['totalHits'] ?? 0);
                if ($preview) {
                    $group['results'] = array_slice($group['results'], 0, 3);
                    if ($group['total'] > 3) $group['more'] = $state->url($base, array_merge($changes, ['ap'=>1]));
                } else {
                    if ($page > 1) $group['previous'] = $state->url($base, array_merge($changes, ['ap'=>$page-1]));
                    $last = (int)($result['totalPages'] ?? 0);
                    if ($page < $last) $group['next'] = $state->url($base, array_merge($changes, ['ap'=>$page+1]));
                }
            } catch (\Throwable $e) {
                $container->get('logger')->error('Auriga search group unavailable.', ['kind'=>$kind,'exception'=>$e]);
                $group['error'] = $labels['unavailable'];
            }
            $groups[] = $group;
        }
        $this->Template->groups = $groups;
    }

    private function publicPage($id): ?PageModel
    {
        if (!$id) return null;
        $page = PageModel::findByPk($id);
        return $page && $page->loadDetails()->isPublic && $page->rootIsPublic && !$page->protected ? $page : null;
    }
}
