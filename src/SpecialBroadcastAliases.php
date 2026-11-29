<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle;

use Doctrine\DBAL\Connection;

final class SpecialBroadcastAliases
{
    public function __construct(private Connection $db) {}

    public function pending(): array { return self::plan($this->rows()); }

    private function rows(): array
    {
        return $this->db->fetchAllAssociative('SELECT b.id, b.`date`, b.chapter, b.special, b.routeAlias, a.numbering FROM tl_broadcast b JOIN tl_adventure a ON a.id=b.pid ORDER BY b.`date`, b.id');
    }

    public static function plan(array $rows): array
    {
        $groups = $used = $changes = [];
        foreach ($rows as $row) {
            $alias = trim((string) $row['routeAlias']);
            if ($alias !== '') $used[$alias] = true;
            $groups[(string) $row['date']][] = $row;
        }
        foreach ($groups as $group) {
            $special = false;
            $bases = $aliases = [];
            foreach ($group as $row) {
                $special = $special || (bool) $row['special'];
                $alias = trim((string) $row['routeAlias']);
                if ($alias !== '') $aliases[$alias] = true;
                if (!ctype_digit((string) $row['numbering']) || (int) $row['numbering'] < 1 || (int) $row['numbering'] > 9999 || !ctype_digit((string) $row['chapter']) || (int) $row['chapter'] < 1 || (int) $row['chapter'] > 99) {
                    $bases['invalid'] = true;
                } else $bases[sprintf('%02d%02d', $row['numbering'], $row['chapter'])] = true;
            }
            if (!$special || count($aliases) > 1) continue;
            if ($aliases) $alias = (string) array_key_first($aliases);
            else {
                if (count($bases) !== 1 || isset($bases['invalid'])) continue;
                $base = (string) array_key_first($bases);
                $next = 1;
                foreach (array_keys($used) as $usedAlias) {
                    if (preg_match('/^'.preg_quote($base, '/').'s([1-9][0-9]*)$/D', (string) $usedAlias, $match)) $next = max($next, (int) $match[1] + 1);
                }
                $alias = $base.'s'.$next;
                $used[$alias] = true;
            }
            foreach ($group as $row) if (trim((string) $row['routeAlias']) === '') $changes[(int) $row['id']] = $alias;
        }
        return $changes;
    }

    public function apply(): int
    {
        return $this->db->transactional(function (): int {
            // Serialize allocation across concurrent backend saves on MariaDB/MySQL.
            if ($this->db->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\AbstractMySQLPlatform) {
                $this->db->fetchFirstColumn('SELECT id FROM tl_broadcast ORDER BY id FOR UPDATE');
            }
            $changes = $this->pending();
            foreach ($changes as $id => $alias) $this->db->update('tl_broadcast', ['routeAlias' => $alias], ['id' => $id]);
            return count($changes);
        });
    }

    public static function onSubmit($dc): void
    {
        (new self(\Contao\System::getContainer()->get('database_connection')))->apply();
    }
}
