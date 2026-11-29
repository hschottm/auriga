<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;
use Hschottm\AurigaBundle\SpecialBroadcastAliases;

final class SpecialBroadcastAliasesMigration extends AbstractMigration
{
    public function __construct(private Connection $db) {}
    public function shouldRun(): bool
    {
        $schema = $this->db->createSchemaManager();
        if (!$schema->tablesExist(['tl_broadcast', 'tl_adventure'])) return false;
        if (!isset($schema->listTableColumns('tl_broadcast')['routealias'])) return false;
        return (new SpecialBroadcastAliases($this->db))->pending() !== [];
    }
    public function run(): MigrationResult
    {
        $count = (new SpecialBroadcastAliases($this->db))->apply();
        return $this->createResult(true, sprintf('Assigned special broadcast aliases to %d records.', $count));
    }
}
