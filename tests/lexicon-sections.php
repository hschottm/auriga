<?php
require getenv('AURIGA_VENDOR_AUTOLOAD') ?: dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/../src/LexiconSections.php';
use Hschottm\AurigaBundle\LexiconSections;
function check($ok, $message) { if (!$ok) throw new RuntimeException($message); }
$entries = array_map(fn($term)=>['term'=>$term, 'url'=>'/lexikon/example'], ['Änne', 'Dora', 'Émile', 'Örtchen', 'Zita', '42', '<script>']);
$letters=LexiconSections::build($entries, 'letters');
check(count($letters)===27 && $letters[0]['entries'][0]['term']==='Änne' && $letters[4]['entries'][0]['term']==='Émile', 'Alphabet and accents');
check(count($letters[26]['entries'])===2, 'Other initials');
$ranges=LexiconSections::build($entries,'ranges');
check(array_column($ranges,'title')===['A–D','E–H','I–L','M–P','Q–T','U–Z','#'], 'Ranges');
check(count($ranges[0]['entries'])===2 && $ranges[5]['entries'][0]['term']==='Zita', 'Range boundaries');
check(LexiconSections::build($entries,'list')===[], 'Plain list');
$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader(__DIR__.'/../src/Resources/contao/templates/modules'), ['autoescape'=>'html','strict_variables'=>true]);
$twig->addFunction(new Twig\TwigFunction('attrs', fn()=>new class {
 public function addClass($value){return $this;}
 public function addStyle($value){return $this;}
 public function __toString(){return '';}
}));
$base=['entries'=>$entries,'labels'=>['empty'=>'Empty','sectionEmpty'=>'No entries','back'=>'Back','cloudShow'=>'Show cloud','cloudList'=>'Show list','cloudPause'=>'Pause','cloudResume'=>'Resume','cloudLabel'=>'Lexicon cloud'],'overviewUrl'=>'/lexikon'];
foreach (['list','letters','ranges','cloud'] as $layout) {
 $html=$twig->render('mod_auriga_lexicon.html.twig',$base+['lexiconLayout'=>$layout,'sections'=>LexiconSections::build($entries,$layout)]);
 check(substr_count($html,'<li>')===count($entries),'Entries lost or duplicated: '.$layout);
 check(!str_contains($html,'<script>') && str_contains($html,'&lt;script&gt;'),'Escaping');
 check(substr_count($html,'<section ')===(['list'=>0,'letters'=>27,'ranges'=>7,'cloud'=>0][$layout]),'Section markup');
}
$html=$twig->render('mod_auriga_lexicon.html.twig',array_replace($base,['entries'=>[]]));
check(str_contains($html,'Empty') && !str_contains($html,'<section '),'Empty overview');
$html=$twig->render('mod_auriga_lexicon.html.twig',$base+['entry'=>['term'=>'Detail','html'=>'<p>Story</p>']]);
check(str_contains($html,'<p>Story</p>') && !str_contains($html,'<section '),'Detail unaffected');
echo "OK: alphabetical grouping, accents, ranges, all Twig layouts, escaping, empty and detail views.\n";
