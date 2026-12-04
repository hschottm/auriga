<?php
require getenv('AURIGA_VENDOR_AUTOLOAD') ?: dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/../src/SpecialBroadcastAliases.php';
require __DIR__.'/../src/Migration/SpecialBroadcastAliasesMigration.php';
use Hschottm\AurigaBundle\SpecialBroadcastAliases;
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$db=Doctrine\DBAL\DriverManager::getConnection(['driver'=>'pdo_sqlite','memory'=>true]);
$migration=new Hschottm\AurigaBundle\Migration\SpecialBroadcastAliasesMigration($db);
check(!$migration->shouldRun(),'Missing schema');
$db->executeStatement('CREATE TABLE tl_adventure (id INTEGER, numbering INTEGER)');
$db->executeStatement("CREATE TABLE tl_broadcast (id INTEGER PRIMARY KEY, pid INTEGER, date INTEGER, chapter INTEGER, special TEXT, routeAlias TEXT DEFAULT '')");
$db->insert('tl_adventure',['id'=>1,'numbering'=>69]);
$add=function($id,$date,$special,$alias='')use($db){$db->insert('tl_broadcast',['id'=>$id,'pid'=>1,'date'=>$date,'chapter'=>2,'special'=>$special,'routeAlias'=>$alias]);};
$add(1,100,'');$add(2,200,'1');$add(3,200,'');$add(4,300,'1');
check($migration->shouldRun(),'Migration missing');
$migration->run();
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=1')==='','Regular preserved');
foreach([2=>'6902s1',3=>'6902s1',4=>'6902s2']as$id=>$expected)check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=?',[$id])===$expected,'Initial ordering / both hours');
check(!$migration->shouldRun(),'Idempotence');
$add(5,150,'1');$add(6,400,'1','6902s8');$add(7,400,'');
(new SpecialBroadcastAliases($db))->apply();
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=5')==='6902s9','Backdated addition / reserved manual alias');
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=7')==='6902s8','Manual alias propagation');
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=2')==='6902s1','Stable existing alias');
$add(8,500,'1','6902s20');$add(9,500,'1','6902s21');$add(10,500,'1');
(new SpecialBroadcastAliases($db))->apply();
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=10')==='','Conflicting aliases not propagated');
$db->update('tl_broadcast',['special'=>''],['id'=>2]);
(new SpecialBroadcastAliases($db))->apply();
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=2')==='6902s1','Flag change preserves published URL');
// Reproduce the backend callback resolution with the actual service definition.
$container = new Symfony\Component\DependencyInjection\ContainerBuilder();
$loader = new Symfony\Component\DependencyInjection\Loader\YamlFileLoader(
    $container,
    new Symfony\Component\Config\FileLocator(__DIR__.'/../src/Resources/config')
);
$loader->load('services.yml');
// This isolated test needs only the callback, not unrelated commands/migrations.
foreach (array_keys($container->getDefinitions()) as $id) {
    if ($id !== SpecialBroadcastAliases::class && $id !== 'service_container') $container->removeDefinition($id);
}
$container->register('database_connection', Doctrine\DBAL\Connection::class)->setSynthetic(true)->setPublic(true);
$container->setParameter('kernel.debug', false);
$container->compile();
$container->set('database_connection', $db);
Contao\System::setContainer($container);
$callback = Contao\System::importStatic(SpecialBroadcastAliases::class);
check($callback === $container->get(SpecialBroadcastAliases::class), 'Backend must resolve the public service');
$add(11,600,'');
$callback->onSubmit(null);
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=11') === '', 'Regular backend save');
$add(12,700,'1');
$callback->onSubmit(null);
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=12') === '6902s22', 'Special backend save');
$callback->onSubmit(null);
check($db->fetchOne('SELECT routeAlias FROM tl_broadcast WHERE id=12') === '6902s22', 'Repeated backend save keeps URL');
echo "OK: migration, allocation, idempotence and real Contao backend callback resolution.\n";
