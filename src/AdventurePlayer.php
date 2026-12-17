<?php

namespace Hschottm\AurigaBundle;

use Contao\CoreBundle\Exception\ResponseException;
use Contao\FrontendUser;
use Contao\System;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;

final class AdventurePlayer
{
    public static function playlist(array $broadcasts): array
    {
        usort($broadcasts, static fn ($a, $b) =>
            [(int) $a['chapter'], (int) $a['hour']] <=> [(int) $b['chapter'], (int) $b['hour']]);
        $chapters = $expected = $missing = [];
        $duration = 0;
        foreach ($broadcasts as $row) {
            $number = (int) $row['chapter'];
            if ($number < 1 || $row['isSpecial']) continue;
            $expected[$number] = true;
            $found = false;
            foreach ($row['audioStories'] as $index => $ranges) {
                if (!$ranges || empty($row['audio'][$index])) continue;
                $chapters[$number] ??= ['number' => $number, 'offset' => $duration, 'parts' => []];
                $times = [];
                foreach ($ranges as $range) {
                    $times[] = [$range['start'], $range['end']];
                    $duration += $range['end'] - $range['start'];
                }
                $chapters[$number]['parts'][] = ['url' => $row['audio'][$index], 'ranges' => $times];
                $found = true;
                break; // Alternate recordings of the same broadcast.
            }
            if ($row['isStory'] && !$found) $missing[$number] = true;
        }
        if (!$chapters) return [];
        $previous = 0;
        foreach ($expected as $number => $_) {
            if ($number - $previous > 1) {
                $missing[$number === $previous + 2 ? $previous + 1 : ($previous + 1).'–'.($number - 1)] = true;
            }
            if (!isset($chapters[$number])) $missing[$number] = true;
            $previous = $number;
        }
        ksort($missing, SORT_NATURAL);
        return ['chapters' => array_values($chapters), 'duration' => $duration, 'missing' => array_keys($missing)];
    }

    /** Called only after the archive group check, on the current adventure page. */
    public static function context(int $adventure, array $rows, array $preference): array
    {
        $container = System::getContainer();
        $user = $container->get('security.token_storage')->getToken()?->getUser();
        $list = self::playlist($rows);
        if (!$list || !$user instanceof FrontendUser || empty($preference['token'])) return [];

        $db = $container->get('database_connection');
        $member = (int) $user->id;
        $request = $container->get('request_stack')->getCurrentRequest();
        $post = $request->request->all();
        $read = static function (bool $lock) use ($db, $member): array {
            $json = $db->fetchOne('SELECT aurigaStoryProgress FROM tl_member WHERE id = ?'.($lock ? ' FOR UPDATE' : ''), [$member]);
            $data = json_decode((string) $json, true);
            return is_array($data) ? $data : [];
        };
        $form = 'auriga_progress_'.$adventure;
        if ($request->isMethod('POST') && ($post['FORM_SUBMIT'] ?? '') === $form) {
            $token = $post['REQUEST_TOKEN'] ?? null;
            $manager = $container->get('contao.csrf.token_manager');
            if (!is_string($token) || !$manager->isTokenValid(new CsrfToken($container->getParameter('contao.csrf_token_name'), $token))) {
                throw new AccessDeniedHttpException('Invalid request token');
            }
            $seconds = filter_var($post['position'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($seconds === false || !is_finite($seconds) || $seconds < 0 || $seconds > $list['duration']) {
                throw new BadRequestHttpException('Invalid position');
            }
            $db->transactional(static function () use ($db, $read, $member, $adventure, $seconds) {
                $data = $read(true);
                if ($seconds > 0) $data[$adventure] = $seconds;
                else unset($data[$adventure]);
                $db->update('tl_member', ['aurigaStoryProgress' => json_encode($data, JSON_THROW_ON_ERROR)], ['id' => $member]);
            });
            $response = new JsonResponse(['saved' => true]);
            $response->headers->set('Cache-Control', 'private, no-store');
            throw new ResponseException($response);
        }

        $GLOBALS['TL_CSS']['auriga_adventure_player'] = 'bundles/hschottmauriga/css/adventure-player.css|static';
        $GLOBALS['TL_JAVASCRIPT']['auriga_adventure_player'] = 'bundles/hschottmauriga/js/adventure-player.js|static';
        return $list + ['position' => $read(false)[$adventure] ?? 0, 'form' => $form];
    }
}
