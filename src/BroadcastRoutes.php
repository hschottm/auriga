<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle;

use Doctrine\DBAL\Connection;

/** One public route per broadcast date, shared by both hours. */
final class BroadcastRoutes
{
    private array $byDate = [];
    private array $byAlias = [];

    public function __construct(Connection $db)
    {
        $groups = [];
        foreach ($db->fetchAllAssociative('SELECT b.`date`, b.chapter, b.routeAlias, a.numbering FROM tl_broadcast b JOIN tl_adventure a ON a.id=b.pid') as $row) {
            $date = (string) $row['date'];
            $explicit = trim((string) $row['routeAlias']);
            if ($explicit !== '') $groups[$date]['explicit'][$explicit] = true;
            if (ctype_digit((string) $row['numbering']) && (int) $row['numbering'] > 0 && ctype_digit((string) $row['chapter']) && (int) $row['chapter'] > 0 && (int) $row['chapter'] < 100) {
                $groups[$date]['auto'][sprintf('%02d%02d', (int) $row['numbering'], (int) $row['chapter'])] = true;
            }
        }
        $candidates = [];
        foreach ($groups as $date => $group) {
            $aliases = $group['explicit'] ?? $group['auto'] ?? [];
            if (count($aliases) !== 1) continue;
            $alias = (string) array_key_first($aliases);
            if (!preg_match('/^[0-9]{4,6}(?:s[1-9][0-9]*)?$/D', $alias)) continue;
            $candidates[$alias][(string) $date] = true;
        }
        foreach ($candidates as $alias => $dates) {
            // Never shadow an existing legacy date route.
            if (count($dates) !== 1 || isset($groups[$alias])) continue;
            $date = (string) array_key_first($dates);
            $this->byDate[$date] = (string) $alias;
            $this->byAlias[$alias] = $date;
        }
    }

    public function alias(int|string $date): string { return $this->byDate[(string) $date] ?? (string) $date; }
    public function date(string $route): ?string
    {
        if (isset($this->byAlias[$route])) return $this->byAlias[$route];
        return preg_match('/^-?[0-9]+$/D', $route) ? $route : null;
    }
}
