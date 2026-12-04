<?php

namespace Hschottm\AurigaBundle;

use Contao\FilesModel;
use Contao\System;
use Contao\Image\ResizeConfiguration;

/** Optional artwork: selected file first, then one conventional archive path. */
final class AdventureIllustration
{
    public static function archivePath(string $root, string $number, bool $compact = false): ?string
    {
        if (!preg_match('/^[0-9]{1,3}$/D', $number) || (int) $number < 1) return null;
        if (!str_starts_with($root, 'files/') || str_contains($root, '..')) return null;
        $number = str_pad((string) (int) $number, 3, '0', STR_PAD_LEFT);
        return rtrim($root, '/') . '/ptw/' . $number . '/ptw_' . $number . ($compact ? '_compact' : '') . '.webp';
    }

    public static function resolve(array $adventure, ?string $archiveRoot = null, bool $compact = false): ?array
    {
        $container = System::getContainer();
        $root = $container->getParameter('kernel.project_dir');
        $paths = [];
        if (!empty($adventure['illustration'])) {
            $file = FilesModel::findByUuid($adventure['illustration']);
            if ($file) $paths[] = $file->path;
        }
        if ($archiveRoot) {
            $folder = FilesModel::findByUuid($archiveRoot);
            if ($folder) {
                $path = self::archivePath($folder->path, (string) ($adventure['numbering'] ?? ''));
                if ($path) {
                    if ($compact) $paths[] = self::archivePath($folder->path, (string) $adventure['numbering'], true);
                    $paths[] = $path;
                }
            }
        }
        foreach ($paths as $path) {
            if (!str_starts_with($path, 'files/') || str_contains($path, '..')
                || !preg_match('~\.(?:jpe?g|png|webp)$~i', $path)) continue;
            $absolute = $root . '/' . $path;
            if (!is_file($absolute) || !is_readable($absolute)) continue;
            $size = @getimagesize($absolute);
            if (!$size) continue;
            try {
                // Contao publishes only cached image derivatives, not the protected archive.
                $factory = $container->get('contao.image.factory');
                $largeWidth = min(1600, $size[0]);
                $smallWidth = min(640, $size[0]);
                $large = $factory->create($absolute, [$largeWidth, 0, ResizeConfiguration::MODE_BOX]);
                $small = $factory->create($absolute, [$smallWidth, 0, ResizeConfiguration::MODE_BOX]);
                $src = $large->getUrl($root);
                $smallSrc = $small->getUrl($root);
            } catch (\Exception $exception) {
                $container->get('logger')->warning('Auriga illustration could not be prepared.', ['exception' => $exception]);
                continue;
            }
            $focus = $adventure['illustrationFocus'] ?? 'center';
            $GLOBALS['TL_CSS'][] = 'bundles/hschottmauriga/css/adventure-illustration.css|static';
            return [
                'src' => $src,
                'srcset' => $smallWidth < $largeWidth ? $smallSrc . ' ' . $smallWidth . 'w, ' . $src . ' ' . $largeWidth . 'w' : '',
                'width' => $size[0], 'height' => $size[1],
                'alt' => $adventure['illustrationAlt'] ?? '',
                'focus' => in_array($focus, ['left', 'center', 'right'], true) ? $focus : 'center',
            ];
        }
        return null;
    }
}
