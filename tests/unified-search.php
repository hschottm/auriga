<?php
/** Isolated module orchestration + real DBAL/Twig/HTTP mocks. No production database. */
namespace Contao\CoreBundle\Framework {
    class ContaoFramework { public function initialize(): void {} }
}
namespace Contao {
    class Input { public static array $values=[]; public static function get($key) { return self::$values[$key] ?? null; } }
    class System { public static $container; public static function getContainer() { return self::$container; } }
    class PageModel {
        public bool $isPublic=true, $rootIsPublic=true, $protected=false;
        public static array $pages=[];
        public function __construct(private string $url) {}
        public static function findByPk($id) { return self::$pages[$id] ?? null; }
        public function loadDetails() { return $this; }
        public function getFrontendUrl($suffix='') { return $this->url.$suffix; }
    }
}
namespace Hschottm\AurigaBundle {
    class ModulePTW {
        public $Template;
        public static $testSession;
        protected function session() { return self::$testSession; }
        public $jumpTo_broadcast=1, $jumpTo_lexicon=2, $jumpTo_song=3, $id=9;
        protected function loadLanguageFile($name) { require __DIR__.'/../src/Resources/contao/languages/de/'.$name.'.php'; }
    }
}
namespace {
require getenv('AURIGA_VENDOR_AUTOLOAD') ?: dirname(__DIR__).'/vendor/autoload.php';
spl_autoload_register(static function($class) {
    $prefix='Hschottm\\AurigaBundle\\';
    if(str_starts_with($class,$prefix)) { $p=__DIR__.'/../src/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php'; if(is_file($p))require_once $p; }
});
function check($ok,$message) { if(!$ok)throw new \RuntimeException($message); }
use Hschottm\AurigaBundle\Search\{MusicSearch,SearchRequest};
use Hschottm\AurigaBundle\{ModuleSearch,AurigaSearchEngine};
use Symfony\Component\HttpClient\{MockHttpClient,Response\MockResponse};
$db=Doctrine\DBAL\DriverManager::getConnection(['driver'=>'pdo_sqlite','memory'=>true]);
$db->executeStatement('CREATE TABLE tl_adventure (id INTEGER, numbering INTEGER)');
$db->executeStatement('CREATE TABLE tl_broadcast (id INTEGER, pid INTEGER, date INTEGER, chapter INTEGER, hour INTEGER, routeAlias TEXT)');
$db->executeStatement('CREATE TABLE tl_broadcast_song (id INTEGER, pid INTEGER, title TEXT, artist TEXT, album TEXT, year INTEGER, labelcode TEXT, songtype INTEGER, genres TEXT)');
$db->executeStatement('CREATE TABLE tl_song_cover (song INTEGER, cover INTEGER)');
$db->executeStatement('CREATE TABLE tl_genre (id INTEGER, name TEXT)');
$db->executeStatement('CREATE TABLE tl_auriga_lexicon (id INTEGER, alias TEXT, published TEXT)');
$db->insert('tl_adventure',['id'=>1,'numbering'=>69]);
$db->insert('tl_broadcast',['id'=>1,'pid'=>1,'date'=>1083448800,'chapter'=>1,'hour'=>2,'routeAlias'=>'']);
$db->insert('tl_auriga_lexicon',['id'=>1,'alias'=>'rimski','published'=>'1']);
for($i=1;$i<=25;$i++)$db->insert('tl_broadcast_song',['id'=>$i,'pid'=>1,'title'=>sprintf('Song %02d',$i),'artist'=>'Paul &amp; Rimski','album'=>'Cayo Coco','year'=>2004,'labelcode'=>'LC100','songtype'=>$i%4]);
$db->insert('tl_broadcast_song',['id'=>26,'pid'=>1,'title'=>'100%_literal!','artist'=>'Other','album'=>'Other','year'=>2005,'labelcode'=>'LC200','songtype'=>0]);
$unavailable = new AurigaSearchEngine(new Symfony\Component\HttpClient\MockHttpClient(
    new Symfony\Component\HttpClient\Response\MockResponse('', ['http_code'=>503])
), 'http://fixture', 'key', 'auriga', musicEnabled:true);
check((new MusicSearch($db, $unavailable))->search('Song')['totalHits']===25, 'SQL fallback on unavailable music index');

if ($url=getenv('AURIGA_MEILI_TEST_URL')) {
    $index='auriga_test_'.bin2hex(random_bytes(5));
    $http=Symfony\Component\HttpClient\HttpClient::create();
    $key='auriga-disposable-test-key-only';
    $engine=new AurigaSearchEngine($http,$url,$key,$index,musicEnabled:true);
    $read=static fn()=>Hschottm\AurigaBundle\Search\MusicIndex::documents($db);
    $dir=sys_get_temp_dir().'/'.$index;
    $command=new Hschottm\AurigaBundle\Command\IndexSearchCommand(
        new Contao\CoreBundle\Framework\ContaoFramework(),
        new Hschottm\AurigaBundle\Search\SearchSources($db,$dir,'files'),
        new AurigaSearchEngine($http,$url,$key,$index), $dir
    );
    $tester=new Symfony\Component\Console\Tester\CommandTester($command);
    try {
        foreach ([true,false,false] as $i=>$dryRun) {
            check($tester->execute(['--music-only'=>true,'--dry-run'=>$dryRun])===0,'Music command');
            $summary=json_decode(substr(trim($tester->getDisplay()),7),true,512,JSON_THROW_ON_ERROR);
            check($summary['documents']===26 && $summary['updated']===($i===2 ? 0 : 26),'Dry run, initial build and repeat before activation');
        }
        $indexed=new MusicSearch($db,$engine);
        check($indexed->search('Rimskii','artist')['totalHits']===25,'Typo tolerance proves index use');
        check($indexed->search('Paul','title')['totalHits']===0,'Restrict field');
        check($indexed->search('','all',['musicbox','wonder'])['totalHits']===13,'Browse OR');
        check($indexed->search('2004','year',['musicbox'])['totalHits']===7,'Year and usage');
        foreach (Hschottm\AurigaBundle\Search\SearchRequest::MUSIC_SORTS as $column) {
            $result=$indexed->search('Rimskii','artist',[],99,10,$column,'desc');
            check($result['page']===3 && count($result['hits'])===5,'Last page '.$column);
            if ($column==='title') check($result['hits'][0]['title']==='Song 05','Descending order');
        }
        $docs=$read();
        array_pop($docs);
        $docs[0]['title']='Changed';
        $docs[0]['hash']='changed';
        $delta=$engine->synchronizeMusic($docs);
        check($delta['updated']===1 && $delta['deleted']===1,'Changed and removed songs');
        check($indexed->search('Song')['totalHits']===24,'Updated index used');
    } finally {
        @unlink($dir.'/var/auriga-search/index.lock');
        @rmdir($dir.'/var/auriga-search');
        @rmdir($dir.'/var');
        @rmdir($dir);
        $http->request('DELETE',$url.'/indexes/'.$index.'_music',['auth_bearer'=>$key])->getContent(false);
    }
}

$music=new MusicSearch($db);
check($music->search('')['totalHits']===0,'No unfiltered empty database browse');
check($music->search('','all',['musicbox'])['totalHits']===7,'Empty query collection browse');
check($music->search('','all',['musicbox','wonder'])['totalHits']===13,'OR usage semantics');
check($music->search('Rimski','artist',['background'])['totalHits']===6,'Field and usage combine');
check($music->search('Cayo Coco')['totalHits']===25,'All fields include albums');
check($music->search('Cayo Coco','title')['totalHits']===0,'Specific field restriction');
check($music->search('%_')['totalHits']===1,'LIKE wildcards literal');
check($music->search("' OR 1=1 --")['totalHits']===0,'Query injection treated as value');
check($music->search('Cayo','title) OR 1=1 --')['totalHits']===25,'Invalid field falls back to safe allowlist');
check(count($music->search('Song','title',[],1,20)['hits'])===20 && count($music->search('Song','title',[],2,20)['hits'])===5,'Music page size controls limit and offset');
check(count($music->search('Song','title',[],1,999)['hits'])===10,'Invalid page size falls back safely');
check((new SearchRequest(['search'=>'Song','results'=>'50']))->perPage===50,'Legacy DPI results count accepted');
check((new SearchRequest(['ar'=>['bad']]))->perPage===10,'Array size rejected');
parse_str(parse_url((new SearchRequest(['ar'=>'20']))->url('/suche',['ap'=>2]),PHP_URL_QUERY),$sizeState);
check($sizeState['ar']==20,'Page size preserved in URLs');
$sorted=$music->search('Song','title',[],1,10,'title','desc');
check($sorted['hits'][0]['title']==='Song 25' && $music->search('Song','title',[],2,10,'title','desc')['hits'][0]['title']==='Song 15','Descending sort precedes pagination');
check($music->search('Song','title',[],1,10,'title','asc')['hits'][0]['title']==='Song 01','Ascending title order');
check(count($music->search('Song','title',[],1,10,'title; DROP TABLE tl_broadcast_song','bad')['hits'])===10,'Sort SQL allowlist');
$sortState=new SearchRequest(['ams'=>'title','amd'=>'desc','ats'=>'adventure_desc']);
check(SearchRequest::remembered([], $sortState->preferences())->storySort==='adventure_desc','Sort preferences remembered');
check((new SearchRequest(['ams'=>['invalid'],'amd'=>'bad','ats'=>'bad']))->musicSort==='artist','Malformed sort rejected');
$first=$music->search('Song','title');$second=$music->search('Song','title',[],2);
check(count($first['hits'])===10 && count(array_intersect(array_column($first['hits'],'id'),array_column($second['hits'],'id')))===0,'Stable disjoint pagination');
check($music->search('Song','title',[],999)['page']===3,'Clamp last music page');
check($first['hits'][0]['artist']==='Paul & Rimski','Legacy HTML entities decoded once');
$state=new SearchRequest(['search'=>'Song','field'=>'artist','page'=>'2']);
check($state->scope==='music' && $state->query==='Song' && $state->page===2,'Legacy DPI state accepted');
$state=new SearchRequest(['aq'=>'Rimski','as'=>'music','au'=>['musicbox','wonder','invalid',['x']],'af'=>'album','ap'=>2]);
parse_str(parse_url($state->url('/suche',['ap'=>3]),PHP_URL_QUERY),$roundtrip);
check((new SearchRequest($roundtrip))->uses===['wonder','musicbox'] && $roundtrip['af']==='album' && $roundtrip['ap']==3,'Pagination preserves filters');
$bad=new SearchRequest(['aq'=>['x'],'as'=>['x'],'au'=>'x','aa'=>['x'],'ap'=>['x']]);
check($bad->query==='' && $bad->scope==='all' && !$bad->uses && !$bad->adventure,'Malformed GET arrays rejected');
$requests=[];$fail=false;
$client=new MockHttpClient(static function($method,$url,$options)use(&$requests,&$fail){
    $payload=json_decode($options['body'],true);$requests[]=$payload;
    if($fail)return new MockResponse('{}',['http_code'=>503]);
    $kind=in_array('kind = "story"',$payload['filter'],true)?'story':'lexicon';
    return new MockResponse(json_encode(['totalHits'=>12,'totalPages'=>2,'hits'=>array_fill(0,10,['kind'=>$kind,'recordId'=>1,'title'=>'Rimski','chapter'=>1,'hour'=>2,'time'=>'17:17–19:50','anchor'=>'auriga-story-1-1037','text'=>'Paul trifft Rimski.'])]));
});
$c=new Symfony\Component\DependencyInjection\Container();
$c->set('database_connection',$db);
$c->set(AurigaSearchEngine::class,new AurigaSearchEngine($client,'http://fixture','secret','auriga'));
Contao\System::$container=$c;
Contao\PageModel::$pages=[1=>new Contao\PageModel('/sendung'),2=>new Contao\PageModel('/lexikon'),3=>new Contao\PageModel('/song')];
$GLOBALS['objPage']=new class { public $cache=3600,$clientCache=3600; public function getFrontendUrl(){return '/suche';} };
$run=static function(array $input, bool $keepSession = false) {
    if (!$keepSession || !Hschottm\AurigaBundle\ModulePTW::$testSession) Hschottm\AurigaBundle\ModulePTW::$testSession = new Symfony\Component\HttpFoundation\Session\Session(new Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage());
    Contao\Input::$values=$input;
    $module=new ModuleSearch();
    $module->Template=new class {
        private array $data=[];
        public function setData($data){$this->data=$data;}public function getData(){return $this->data;}
        public function __set($k,$v){$this->data[$k]=$v;}
    };
    (new ReflectionMethod($module,'compile'))->invoke($module);
    return $module->Template->getData();
};
// The production container does not expose a public logger.
check(!$c->has('logger'), 'Logger is private');
$choko=$run(['af'=>'all','amd'=>'desc','ams'=>'title','ap'=>1,'aq'=>'Choko','ar'=>10,'as'=>'music','av'=>1]);
check($choko['groups'][0]['error']==='' && $choko['groups'][0]['total']===0, 'Choko returns an empty result without a public logger');
$data=$run(['aq'=>'Rimski']);
check(array_column($data['groups'],'kind')===['music','story','lexicon'],'All search produces separate groups');
foreach($data['groups'] as $g)check(count($g['results'])===3 && $g['more']!=='','Each group has preview and more link');
check($data['groups'][0]['results'][0]['url']==='/song/song/1' && str_contains($data['groups'][0]['results'][0]['broadcastUrl'],'/broadcast/6901'),'Song and readable broadcast links');
check(str_contains($data['groups'][0]['results'][0]['artistUrl'], 'af=artist'), 'Artist links search its field');
check(str_contains($data['groups'][0]['results'][0]['yearUrl'], 'af=year'), 'Year links search its field');
check($data['groups'][0]['results'][0]['coverUrl']==='bundles/hschottmauriga/images/cover-placeholder.svg', 'Missing covers use site placeholder');
check(str_ends_with($data['groups'][1]['results'][0]['url'],'#auriga-story-1-1037'),'Story section anchor');
$fail=true;$partial=$run(['aq'=>'Rimski']);
check(count($partial['groups'][0]['results'])===3 && $partial['groups'][1]['error']!=='' && $partial['groups'][2]['error']!=='','Music survives Meilisearch outage');
$requests=[];$browse=$run(['as'=>'music','au'=>['musicbox']]);
check(!$requests && $browse['groups'][0]['total']===7 && $browse['searched'],'Empty collection does not contact Meilisearch');
$fail=false;$requests=[];$filtered=$run(['aq'=>'Rimski','as'=>'text','aa'=>69]);
check(in_array('adventure = 69',$requests[0]['filter'],true) && !in_array('adventure = 69',$requests[1]['filter'],true),'Adventure filter applies only to stories');
$detail=$run(['aq'=>'Rimski','as'=>'text','ak'=>'story','ap'=>2]);
check(count($detail['groups'])===1 && count($detail['groups'][0]['results'])===10 && $detail['groups'][0]['previous']!=='','Full group pagination');
$sized=$run(['aq'=>'Song','as'=>'music','ar'=>20]);
check(count($sized['groups'][0]['results'])===20 && str_contains($sized['groups'][0]['next'],'ar=20'),'Module size and next URL');
$sizedNext=$run(['aq'=>'Song','as'=>'music','ar'=>20,'ap'=>2]);
check(count($sizedNext['groups'][0]['results'])===5 && $sizedNext['groups'][0]['next']==='','Module last page with changed size');
$requests=[];$run(['aq'=>'Rimski','as'=>'text','ak'=>'story','ar'=>50,'ap'=>999]);
check($requests[0]['hitsPerPage']===50 && $requests[0]['page']===999,'Meilisearch page size without 1000-hit boundary');
$legacy=$run(['search'=>'Song','field'=>'title','page'=>2]);
check($legacy['scope']==='music' && count($legacy['groups'][0]['results'])===10,'Old DPI query works on unified page');
Contao\PageModel::$pages[2]->protected=true;$partial=$run(['aq'=>'Rimski']);
check($partial['groups'][2]['error']!=='' && $partial['groups'][0]['error']==='','Protected target fails only its own group');
Contao\PageModel::$pages[2]->protected=false;
$run(['aq'=>'Song','as'=>'music','af'=>'title','au'=>['musicbox'],'ar'=>20]);
$remembered=$run([],true);
check($remembered['scope']==='music' && $remembered['uses']===['musicbox'] && $remembered['perPage']===20 && $remembered['query']==='', 'Filters remembered without old query');
$nextSearch=$run(['aq'=>'Other'],true);
check($nextSearch['uses']===['musicbox'] && $nextSearch['field']==='title','Query-only request inherits filters');
$unchecked=$run(['av'=>'1','aq'=>'Song','as'=>'music','af'=>'title','ar'=>20],true);
check($unchecked['uses']===[],'Unchecking all usage boxes does not restore remembered values');
$run(['as'=>'music','au'=>['wonder'],'ar'=>50]);
$linked=$run(['search'=>'Song','field'=>'artist'],true);
check($linked['uses']===[] && $linked['field']==='artist','Legacy links do not inherit hidden restrictions');
$run(['as'=>'music','au'=>['wonder'],'ar'=>50]);
$reset=$run(['areset'=>'1','aq'=>'Song','as'=>'music','au'=>['wonder'],'ar'=>50],true);
check($reset['query']==='Song' && $reset['scope']==='all' && $reset['perPage']===10 && $reset['uses']===[], 'Reset retains query but restores default filters');
check($run([],true)['uses']===[] && $run([],true)['scope']==='all','Reset clears stored preferences');
$sortedModule=$run(['aq'=>'Song','as'=>'music','ams'=>'title','amd'=>'desc','ap'=>2]);
check($sortedModule['groups'][0]['results'][0]['title']==='Song 15','Module forwards sort and page');
parse_str(parse_url($sortedModule['musicHeaders']['title']['url'],PHP_URL_QUERY),$sortLink);
check($sortLink['amd']==='asc' && $sortLink['ap']==1 && $sortLink['aq']==='Song','Header toggles direction, preserves query and resets page');
$run(['aq'=>'Rimski','as'=>'text','ak'=>'story','ats'=>'adventure_desc']);
check(end($requests)['sort']===['adventure:desc','chapter:desc','hour:desc','start:desc','id:desc'],'Module forwards adventure sort');
// Follow a music search link from elsewhere on the site without losing display preferences.
$run(['aq'=>'Song','as'=>'music','ar'=>50]);
check($run(['search'=>'Song','field'=>'title'],true)['perPage']===50,'Legacy broadcast links retain remembered page size');
check($run(['aq'=>'Song','as'=>'music'],true)['perPage']===50,'Explicit scope without size retains page size');
check($run(['search'=>'Song','field'=>'title','results'=>20],true)['perPage']===20,'Explicit legacy result count overrides saved size');
check($run(['aq'=>'Song','as'=>'music','ar'=>100],true)['perPage']===100,'Explicit modern result count overrides saved size');
check($run([],true)['perPage']===100,'Updated page size survives return to search');
// Real Twig with strict variables, same fixtures as module output.
$loader=new Twig\Loader\FilesystemLoader(__DIR__.'/../src/Resources/contao/templates/modules');
$loader->addPath(__DIR__.'/../src/Resources/contao/templates', 'Contao');
$twig=new Twig\Environment($loader,['autoescape'=>'html','strict_variables'=>true]);
$twig->addFunction(new Twig\TwigFunction('attrs',static fn($value=null)=>new Contao\CoreBundle\String\HtmlAttributes($value)));
$twig->getRuntime(Twig\Runtime\EscaperRuntime::class)->addSafeClass(Contao\CoreBundle\String\HtmlAttributes::class, ['html']);
foreach([$data,$browse,$detail,$legacy,$run([]),$run(['aq'=>'x']),$run(['aq'=>['invalid']])] as $fixture) {
    $html=$twig->render('mod_auriga_search.html.twig',$fixture);
    check(str_contains($html,'role="search"'),'Form always available');
}
$tableHtml=$twig->render('mod_auriga_search.html.twig',$sized);
$dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$tableHtml);$xp=new DOMXPath($dom);
check($xp->query('//table/tbody/tr')->length===20 && $xp->query('//table/thead/tr/th')->length===8,'Music rendered as compact semantic table');
check($xp->query('//th[@aria-sort="ascending"]/form/button')->length===1, 'Active header exposes accessible sort direction');
check($xp->query('//thead//a')->length===0 && $xp->query('//thead//form[@method="get"]')->length===7, 'Sort controls do not expose crawlable URLs');
check($xp->query('//thead//input[@name="ar" and @value="20"]')->length===7, 'Sort forms retain page size');
check($xp->query('//tbody//a[contains(@href,"aq=") and not(@rel="nofollow")]')->length===0, 'Search pivots are marked nofollow');
check($xp->query('//select[@name="ar"]/option[@selected and @value="20"]')->length===1,'Selected size rendered');
$multi=$run(['as'=>'music','au'=>['musicbox','wonder']]);
@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$twig->render('mod_auriga_search.html.twig',$multi));
$xp=new DOMXPath($dom);
check($xp->query('//thead//form[input[@name="au[]" and @value="musicbox"] and input[@name="au[]" and @value="wonder"]]')->length===7, 'Every sort retains both usage filters');
$html=$twig->render('mod_auriga_search.html.twig',$browse);
check(str_contains($html,'value="musicbox" checked') && str_contains($html,'Filter (1)') && str_contains($html,'Musicbox von Cayo Coco'),'Visible collection state');
$fixture=$data;$fixture['groups'][0]['results'][0]['artist']='<script>alert(1)</script>';
check(!str_contains($twig->render('mod_auriga_search.html.twig',$fixture),'<script>'),'Music fields escaped');
if($out=getenv('AURIGA_PREVIEW_DIR')) {
    $css=file_get_contents(__DIR__.'/../src/Resources/public/css/search.css');
    foreach(['all'=>$data,'music'=>$browse,'empty'=>$run([])] as $name=>$fixture)file_put_contents($out.'/'.$name.'.html','<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{font-family:system-ui;margin:0;padding:24px;color:#212529}a{color:#0667cb}'.$css.'</style>'.$twig->render('mod_auriga_search.html.twig',$fixture).'</html>');
}
echo "OK: music fields/usage OR filters, literal search, pagination, legacy URLs, grouped module results, partial failure, public targets, empty collection browsing, Twig and escaping\n";
}
