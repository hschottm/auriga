<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle;

use Contao\{BackendTemplate, Input, PageModel, System};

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
        global $objPage;
        $objPage->cache = 0; $objPage->clientCache = 0;
        $this->loadLanguageFile('auriga_search');
        $labels = $GLOBALS['TL_LANG']['auriga_search'];
        $container = System::getContainer();
        $get = static fn(string $name): string => is_string(Input::get($name)) ? Input::get($name) : '';
        $q = trim($get('aq')); $kind = $get('ak');
        if (!in_array($kind,['','story','lexicon'],true)) $kind = '';
        $adventure = max(0,min(9999,(int)$get('aa')));
        $page = max(1,min(100,(int)$get('ap')));
        $this->Template->setData(array_merge($this->Template->getData(),[
            'searchId'=>'auriga-search-'.$this->id, 'labels'=>$labels, 'query'=>$q, 'kind'=>$kind, 'adventure'=>$adventure,
            'action'=>$objPage->getFrontendUrl(), 'results'=>[], 'searched'=>$q !== '', 'error'=>'', 'total'=>0, 'previous'=>'', 'next'=>'',
        ]));
        if ($q === '') return;
        if (mb_strlen($q)<2 || mb_strlen($q)>200) { $this->Template->error=$labels['length']; return; }
        $broadcastPage = PageModel::findByPk($this->jumpTo_broadcast);
        $lexiconPage = PageModel::findByPk($this->jumpTo_lexicon);
        // This initial index is for public stories and lexicon pages only. Do not expose protected target content.
        foreach ([$broadcastPage,$lexiconPage] as $target) {
            if (!$target || !$target->loadDetails()->isPublic || !$target->rootIsPublic || $target->protected) { $this->Template->error=$labels['unavailable']; return; }
        }
        try {
            $result = $container->get(AurigaSearchEngine::class)->search($q,$kind,$adventure,$page);
            $db = $container->get('database_connection'); $routes = new BroadcastRoutes($db); $hits=[];
            foreach ($result['hits'] ?? [] as $hit) {
                if ($hit['kind'] === 'lexicon') {
                    $record = $db->fetchAssociative("SELECT alias FROM tl_auriga_lexicon WHERE id=? AND published='1'",[(int)$hit['recordId']]);
                    if (!$record || !$record['alias']) continue;
                    $url = $lexiconPage->getFrontendUrl('/lexicon/'.rawurlencode($record['alias']));
                } elseif ($hit['kind'] === 'story') {
                    $record = $db->fetchAssociative('SELECT `date` FROM tl_broadcast WHERE id=?',[(int)$hit['recordId']]);
                    if (!$record) continue;
                    $url = $broadcastPage->getFrontendUrl('/broadcast/'.rawurlencode($routes->alias($record['date']))).'#'.rawurlencode((string)($hit['anchor'] ?? 'auriga-story-'.(int)$hit['recordId']));
                } else continue;
                // Cropped text is still untrusted: Twig escapes it, including any Meilisearch markup.
                $hit['snippet'] = $hit['_formatted']['text'] ?? mb_substr($hit['text'] ?? '',0,320);
                $hit['url'] = $url; $hits[] = $hit;
            }
            $this->Template->results = $hits;
            $this->Template->total = (int)($result['totalHits'] ?? 0);
            $link = static fn(int $p) => $objPage->getFrontendUrl().'?'.http_build_query(['aq'=>$q,'ak'=>$kind,'aa'=>$adventure ?: '', 'ap'=>$p],'','&',PHP_QUERY_RFC3986);
            if ($page>1) $this->Template->previous=$link($page-1);
            if ($page<min(100,(int)($result['totalPages'] ?? 0))) $this->Template->next=$link($page+1);
        } catch (\Throwable $e) {
            $container->get('logger')->error('Auriga search unavailable.', ['exception'=>$e]);
            $this->Template->error=$labels['unavailable'];
        }
    }
}
