<?php
require __DIR__.'/contao57-integration.php';
use Hschottm\AurigaBundle\PlayerPreference;
use Hschottm\AurigaBundle\AdventurePlayer;
Contao\Controller::loadDataContainer('tl_member');
check(isset($GLOBALS['TL_DCA']['tl_member']['fields']['aurigaPlaybackMode']['sql']), 'Preference schema missing');
// This harness is guarded above to only use an isolated auriga57_test_* database.
$columns = $db->createSchemaManager()->listTableColumns('tl_member');
if (!isset($columns['aurigaplaybackmode'])) $db->executeStatement("ALTER TABLE tl_member ADD aurigaPlaybackMode varchar(5) NOT NULL DEFAULT 'full'");
if (!isset($columns['aurigastoryprogress'])) $db->executeStatement('ALTER TABLE tl_member ADD aurigaStoryProgress TEXT NULL');
$storage = $container->get('security.token_storage');
$oldToken = $storage->getToken();
$id = null;
try {
    check(PlayerPreference::context()['mode'] === 'full', 'Guest default');
    $request->setMethod('POST');
    $request->request->set('FORM_SUBMIT','auriga_player_preference');
    try { PlayerPreference::context(); throw new RuntimeException('Guest write accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) {}
    $db->insert('tl_member', ['username'=>'auriga-pref-'.bin2hex(random_bytes(6)), 'aurigaPlaybackMode'=>'full']);
    $id = (int) $db->lastInsertId();
    $member = (new ReflectionClass(Contao\FrontendUser::class))->newInstanceWithoutConstructor();
    $member->id = $id;
    $token = new Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken($member,'contao_frontend',['ROLE_MEMBER']);
    $request->getSession()->start();
    $request->getSession()->set('_security_contao_frontend',serialize($token));
    $storage->setToken($token);
    try { PlayerPreference::context(); throw new RuntimeException('Missing CSRF accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) {}
    $request->setMethod('GET');
    $context = PlayerPreference::context();
    check($context['mode'] === 'full' && $context['token'] !== '', 'Member default');
    $request->setMethod('POST');
    $request->request->set('REQUEST_TOKEN', $context['token']);
    $request->request->set('mode', 'invalid');
    try { PlayerPreference::context(); throw new RuntimeException('Invalid mode accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\BadRequestHttpException $e) {}
    foreach (['story','full'] as $mode) {
        $request->request->set('mode', $mode);
        $request->request->set('memberId', 999999);
        try { PlayerPreference::context(); throw new RuntimeException('Missing save response'); }
        catch (Contao\CoreBundle\Exception\ResponseException $e) {
            check(json_decode($e->getResponse()->getContent(), true)['mode'] === $mode, 'Save response');
        }
        $request->setMethod('GET');
        check(PlayerPreference::context()['mode'] === $mode, 'Stored account preference not read');
        $request->setMethod('POST');
    }
    $rows = [['chapter'=>1,'hour'=>1,'isStory'=>true,'isSpecial'=>false,'audio'=>['one.mp3'],
        'audioStories'=>[[['start'=>20,'end'=>50]]]]];
    $request->request->replace(['FORM_SUBMIT'=>'auriga_progress_9','position'=>'12.5','memberId'=>999999]);
    try { AdventurePlayer::context(9,$rows,$context); throw new RuntimeException('Missing CSRF accepted for progress'); }
    catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) {}
    $request->request->set('REQUEST_TOKEN',$context['token']);
    $request->request->set('position','31');
    try { AdventurePlayer::context(9,$rows,$context); throw new RuntimeException('Out of range progress accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\BadRequestHttpException $e) {}
    foreach ([12.5, 0] as $position) {
        $request->setMethod('POST');
        $request->request->set('position',(string)$position);
        try { AdventurePlayer::context(9,$rows,$context); throw new RuntimeException('Missing progress response'); }
        catch (Contao\CoreBundle\Exception\ResponseException $e) {
            check(json_decode($e->getResponse()->getContent(),true)['saved'], 'Progress response');
        }
        $request->setMethod('GET');
        check(AdventurePlayer::context(9,$rows,$context)['position'] === $position, 'Progress did not persist');
        check(AdventurePlayer::context(10,$rows,$context)['position'] === 0, 'Progress leaked between adventures');
    }
    echo "OK: account preference persists, guest/CSRF/invalid writes rejected, posted member id ignored\n";
} finally {
    if ($id) $db->delete('tl_member',['id'=>$id]);
    $request->setMethod('GET');
    $request->request->replace([]);
    $request->getSession()->remove('_security_contao_frontend');
    $storage->setToken($oldToken);
}
