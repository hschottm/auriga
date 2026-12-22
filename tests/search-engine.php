<?php
/** Isolated fixtures, no application database. Optional real Meilisearch uses a disposable dedicated index. */
require getenv('AURIGA_VENDOR_AUTOLOAD') ?: dirname(__DIR__).'/vendor/autoload.php';
spl_autoload_register(static function($class) {
    $prefix='Hschottm\\AurigaBundle\\';
    if (str_starts_with($class,$prefix)) {
        $file=__DIR__.'/../src/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
        if (is_file($file)) require_once $file;
    }
});
use Hschottm\AurigaBundle\{AurigaSearchEngine, Search\SearchDocument, Search\SearchSources};
use Symfony\Component\HttpClient\{MockHttpClient, Response\MockResponse, HttpClient};
function check($condition,$message) { if (!$condition) throw new RuntimeException($message); }
$meta=['recordId'=>1,'date'=>'1000','title'=>'82. Physik und Wahnsinn','adventure'=>82,'chapter'=>1,'hour'=>2,'alias'=>''];
$md="# Titel\n\nTranskriptionshinweise nicht suchen\n\n## 01:10–03:20 · Abenteuer\n\nRimski rettet **Paul**. [Mo2Yo](mo.md) hilft.\n\n## 05:00–06:00 · Song\n\nGeheimes Lied\n\n## 01:02:03–01:03:04 · Abenteuer\n\nFlostre entdeckt eine Rutschbahn. <script>alert(1)</script>\n\n## Abspann\n\nNicht indexieren";
$docs=SearchDocument::story($md,$meta,'fixture');
check(count($docs)===2,'Only narrative sections');
check($docs[0]['start']===70 && $docs[1]['start']===3723 && $docs[1]['time']==='62:03–63:04','Both timestamp formats');
check(str_contains($docs[0]['text'],'Paul') && !str_contains($docs[0]['text'],'mo.md'),'Markdown plain text');
check(!str_contains(json_encode($docs),'Geheimes Lied') && !str_contains(json_encode($docs),'Transkriptionshinweise'),'No song/notes');
$lex=SearchDocument::lexicon("# Rimski\n\nEin lispelndes Einhorn.\n\n## Quellen\n\nNiemalsquellentreffer", ['recordId'=>2,'title'=>'Rimski','adventure'=>0,'chapter'=>0,'hour'=>0,'date'=>'','alias'=>'rimski']);
check(count($lex)===1 && !str_contains($lex[0]['text'],'Niemalsquellentreffer'),'Lexicon sources excluded');
check(SearchDocument::story($md,$meta,'fixture')[0]['hash']===$docs[0]['hash'],'Stable content hash');
$seen=[];
$mock=new MockHttpClient(static function($method,$url,$options) use (&$seen) {
    $seen[]=[$method,$url,$options];
    return new MockResponse(json_encode(['hits'=>[],'totalHits'=>0,'totalPages'=>0]));
});
$engine=new AurigaSearchEngine($mock,'http://search.test','secret','auriga','future-embedder');
$engine->search('Rimski','story',82,2);$body=json_decode($seen[0][2]['body'],true);
check($body['filter']===['kind = "story"','adventure = 82'] && $body['page']===2,'Filters and pagination');
check($body['hybrid']===['embedder'=>'future-embedder','semanticRatio'=>0.5],'Opt-in hybrid search');
$engine->search('a');check(count($seen)===1,'Short queries never reach backend');
try {(new AurigaSearchEngine(new MockHttpClient(new MockResponse('{}',['http_code'=>503])),'http://search.test','secret','auriga'))->search('test');throw new Exception('Expected error');}catch(RuntimeException $e){check(str_contains($e->getMessage(),'HTTP 503'),'Backend failure surfaced');}
$failure=new MockHttpClient(static function($method,$url,$options) {
    if (str_ends_with($url,'/indexes/auriga')) return new MockResponse('{}',['http_code'=>404]);
    if (str_ends_with($url,'/indexes')) return new MockResponse('{"taskUid":5}');
    return new MockResponse('{"status":"failed","error":{"code":"invalid_api_key"}}');
});
try{(new AurigaSearchEngine($failure,'http://search.test','secret','auriga'))->synchronize($docs);throw new Exception('Expected task failure');}catch(RuntimeException $e){check(str_contains($e->getMessage(),'task 5 failed'),'Async failure is not success');}
// Real DBAL, private temporary filesystem; only plain-path references (UUID lookup belongs to Contao integration).
$dir=sys_get_temp_dir().'/auriga-search-'.bin2hex(random_bytes(5));mkdir($dir.'/files/ptw/082',0777,true);
file_put_contents($dir.'/files/ptw/082/a.md',$md);
$db=Doctrine\DBAL\DriverManager::getConnection(['driver'=>'pdo_sqlite','memory'=>true]);
$db->executeStatement('CREATE TABLE tl_broadcast_file (pid INTEGER, filename TEXT, sorting INTEGER)');
$db->executeStatement('CREATE TABLE tl_broadcast (id INTEGER, pid INTEGER, date INTEGER, chapter INTEGER, hour INTEGER, files BLOB)');
$db->executeStatement('CREATE TABLE tl_adventure (id INTEGER, numbering INTEGER, title TEXT)');
$db->executeStatement('CREATE TABLE tl_auriga_lexicon (id INTEGER, term TEXT, alias TEXT, markdownFile BLOB, published TEXT)');
$db->insert('tl_adventure',['id'=>1,'numbering'=>82,'title'=>'Physik und Wahnsinn']);
$db->insert('tl_broadcast',['id'=>1,'pid'=>1,'date'=>1000,'chapter'=>1,'hour'=>2,'files'=>serialize(['files/ptw/082/a.mp3'])]);
$db->insert('tl_broadcast_file',['pid'=>1,'filename'=>'files/ptw/082/a.mp3','sorting'=>1]);
$db->insert('tl_auriga_lexicon',['id'=>2,'term'=>'Rimski','alias'=>'rimski','markdownFile'=>'files/lexicon-fixture.md','published'=>'1']);
$db->insert('tl_auriga_lexicon',['id'=>3,'term'=>'Secret','alias'=>'secret','published'=>'']);
$db->insert('tl_auriga_lexicon',['id'=>4,'term'=>'No file','alias'=>'no-file','published'=>'1']);
file_put_contents($dir.'/files/lexicon-fixture.md', '# Rimski'."\n\n".'Ein Einhorn');
$source=new SearchSources($db,$dir,'files');$all=$source->documents();
check(count($all)===3,'Source deduplication and unpublished exclusion');
file_put_contents($dir.'/files/ptw/082/a.md',"\xFF");
try{$source->documents();throw new Exception('Expected invalid file failure');}catch(RuntimeException $e){check(str_contains($e->getMessage(),'Markdown'),'Unreadable file aborts pruning');}
unlink($dir.'/files/ptw/082/a.md');rmdir($dir.'/files/ptw/082');
try{$source->documents();throw new Exception('Expected missing mount failure');}catch(RuntimeException $e){check(str_contains($e->getMessage(),'directory unavailable'),'Missing mount aborts pruning');}
unlink($dir.'/files/lexicon-fixture.md');rmdir($dir.'/files/ptw');rmdir($dir.'/files');rmdir($dir);
echo "OK: extraction, timestamps, escaping inputs, filtering, hybrid opt-in, errors, source selection and mount protection\n";
if ($url=getenv('AURIGA_MEILI_TEST_URL')) {
    $index='auriga_test_'.bin2hex(random_bytes(5));$http=HttpClient::create();$key='auriga-disposable-test-key-only';
    $engine=new AurigaSearchEngine($http,$url,$key,$index);
    try {
        $r=$engine->synchronize(array_merge($docs,$lex),true);check($r['updated']===3,'Dry run');
        $r=$engine->synchronize(array_merge($docs,$lex));check($r['updated']===3,'Initial indexing');
        $r=$engine->synchronize(array_merge($docs,$lex));check($r['unchanged']===3 && $r['updated']===0,'Idempotent second run');
        check($engine->search('Rimksi')['totalHits']>=1,'Typo tolerance');
        $r=$engine->search('Rimski','story',82);check($r['totalHits']===1 && $r['hits'][0]['start']===70,'Search and metadata');
        check($engine->search('Rimski','lexicon')['totalHits']===1,'Lexicon filter');
        check($engine->search('Niemalsquellentreffer')['totalHits']===0,'Excluded source text');
        $ordered=[];
        foreach ([10,2,9] as $number) {
            $d=$docs[0];$d['id']='sort_'.$number;$d['hash']='sort_'.$number;$d['adventure']=$number;
            $d['text']=$number===10 ? 'Sortfixture' : 'Sortfixture in a longer passage';$ordered[]=$d;
        }
        $engine->synchronize(array_merge($docs,$lex,$ordered));
        check(array_column($engine->search('Sortfixture','story',0,1,10,'adventure_asc')['hits'],'adventure')===[2,9,10],'Real numeric adventure order across relevance differences');
        check(array_column($engine->search('Sortfixture','story',0,1,10,'adventure_desc')['hits'],'adventure')===[10,9,2],'Real descending adventure order');
        $engine->synchronize(array_merge($docs,$lex));
        $many=[];
        for ($i=0;$i<1005;$i++) {
            $d=$docs[0];$d['id']='paging_'.$i;$d['hash']='paging_'.$i;$d['start']=$i;
            $d['text']='Pagingfixture';$many[]=$d;
        }
        $engine->synchronize($many);
        $page=$engine->search('Pagingfixture','story',0,101,10,'adventure_asc');
        check($page['totalHits']===1005 && count($page['hits'])===5 && $page['hits'][0]['start']===1000,'All results beyond 1000 reachable');
        $engine->synchronize(array_merge($docs,$lex));
        $changed=$docs[0];$changed['text']='Rimski findet Wunderbananen';$changed['hash']='changed';
        $r=$engine->synchronize([$changed]);check($r['updated']===1 && $r['deleted']===2,'Updates and removal');
        check($engine->search('Wunderbananen')['totalHits']===1 && $engine->search('Flostre')['totalHits']===0,'Fresh results');
        echo "OK: real Meilisearch indexing, idempotency, typo tolerance, filters, updates and deletions\n";
    } finally { $http->request('DELETE',$url.'/indexes/'.$index,['auth_bearer'=>$key])->getContent(); }
}
// Render the shipped search template with Contao's real attribute object and Twig escaping.
$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader(__DIR__.'/../src/Resources/contao/templates/modules'),['autoescape'=>'html','strict_variables'=>true]);
$twig->getLoader()->addPath(__DIR__.'/../src/Resources/contao/templates', 'Contao');
$twig->addFunction(new Twig\TwigFunction('attrs',static fn($value=null)=>new Contao\CoreBundle\String\HtmlAttributes($value)));
$twig->getRuntime(Twig\Runtime\EscaperRuntime::class)->addSafeClass(Contao\CoreBundle\String\HtmlAttributes::class, ['html']);
require __DIR__.'/../src/Resources/contao/languages/de/auriga_search.php';
$data=['musicSort'=>'artist','musicDirection'=>'asc','storySort'=>'relevance','storySorts'=>Hschottm\AurigaBundle\Search\SearchRequest::STORY_SORTS,'perPage'=>10,'pageSizes'=>Hschottm\AurigaBundle\Search\SearchRequest::PAGE_SIZES,'searchId'=>'search-1','labels'=>$GLOBALS['TL_LANG']['auriga_search'],'query'=>'"><script>alert(1)</script>', 'scope'=>'text','kind'=>'story','field'=>'all','uses'=>[],'chips'=>[],
    'fields'=>Hschottm\AurigaBundle\Search\MusicSearch::FIELDS,'usages'=>array_keys(Hschottm\AurigaBundle\Search\MusicSearch::TYPES),
    'adventure'=>82,'action'=>'/suche','searched'=>true,'error'=>'',
    'groups'=>[['kind'=>'story','title'=>'Geschichten','total'=>1,'error'=>'','more'=>'','previous'=>'','next'=>'/suche?aq=Rimski&ap=2',
    'results'=>[['url'=>'/sendung/broadcast/8201#test','title'=>'<script>title</script>','kind'=>'story','chapter'=>1,'hour'=>2,'time'=>'01:10–03:20','snippet'=>'<img src=x onerror=alert(1)>']]]]];
$html=$twig->render('mod_auriga_search.html.twig',$data);
check(!str_contains($html,'<script>') && !str_contains($html,'<img') && str_contains($html,'&lt;script&gt;'),'Escaped results and form');
check(str_contains($html,'role="search"') && str_contains($html,'rel="next nofollow"') && str_contains($html,'01:10–03:20'),'Accessible form, pagination, times');
$rendered=Hschottm\AurigaBundle\StoryMarkdown::withStoryAnchors(Hschottm\AurigaBundle\StoryMarkdown::render(Hschottm\AurigaBundle\StoryTranscript::extract($md)),1,'fixture');
foreach($docs as $doc)check(str_contains($rendered,'id="'.$doc['anchor'].'"'),'Search anchor exists in story rendering');
// Load the new services through Symfony's actual YAML loader, checking all explicit arguments.
$c=new Symfony\Component\DependencyInjection\ContainerBuilder();
$c->setParameter('kernel.project_dir','/tmp/auriga-search-fixture');$c->setParameter('contao.upload_path','files');
foreach(['http_client','database_connection','contao.framework'] as $name)$c->register($name)->setSynthetic(true);
$c->register('logger',Psr\Log\NullLogger::class)->setPublic(false);
$loader=new Symfony\Component\DependencyInjection\Loader\YamlFileLoader($c,new Symfony\Component\Config\FileLocator(__DIR__.'/../src/Resources/config'));
$loader->load('services.yml');
check($c->getDefinition(AurigaSearchEngine::class)->isPublic(),'Engine available to Contao module');
check($c->getDefinition(Hschottm\AurigaBundle\Command\IndexSearchCommand::class)->hasTag('console.command'),'Indexer registered');
echo "OK: real Twig rendering/escaping, section anchors and service definitions\n";

require_once __DIR__.'/../src/Resources/contao/modules/ModulePTW.php';
check(class_exists(Hschottm\AurigaBundle\ModuleSearch::class), 'Frontend module loads against actual Contao');
$c->getDefinition(Hschottm\AurigaBundle\Command\IndexSearchCommand::class)->setPublic(true);
$c->compile();
check(!$c->has('logger'), 'Logger stays private after compilation');
$c->set('http_client',$mock);
check($c->get(AurigaSearchEngine::class)->logger instanceof Psr\Log\NullLogger, 'Search service receives private logger');
echo "OK: Contao module class and compiled Symfony service container\n";
