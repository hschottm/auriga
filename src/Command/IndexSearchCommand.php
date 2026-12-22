<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Command;

use Contao\CoreBundle\Framework\ContaoFramework;
use Hschottm\AurigaBundle\{AurigaSearchEngine, Search\SearchSources};
use Symfony\Component\Console\{Attribute\AsCommand, Command\Command, Input\InputInterface, Input\InputOption, Output\OutputInterface};

#[AsCommand(name: 'auriga:search:index', description: 'Index stories, lexicon and optionally music in Meilisearch.')]
final class IndexSearchCommand extends Command
{
    public function __construct(private ContaoFramework $framework, private SearchSources $sources, private AurigaSearchEngine $engine, private string $projectDir)
    { parent::__construct(); }
    protected function configure(): void
    {
        $this->addOption('music-only',null,InputOption::VALUE_NONE,'Synchronize only the separate music index, even before activation.')
            ->addOption('dry-run',null,InputOption::VALUE_NONE,'Read sources and compare the index without writing.')
            ->addOption('allow-empty',null,InputOption::VALUE_NONE,'Allow clearing the index when no source documents exist.');
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $directory = $this->projectDir.'/var/auriga-search';
        if (!is_dir($directory) && !mkdir($directory,0770,true) && !is_dir($directory)) throw new \RuntimeException('Cannot create search lock directory.');
        $lock = fopen($directory.'/index.lock','c');
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) { $output->writeln('<error>An index run is already active.</error>'); return Command::FAILURE; }
        try {
            $this->framework->initialize();
            if (!$input->getOption('music-only')) {
                $output->writeln('Reading assigned Markdown sources…');
                $documents = $this->sources->documents();
                if (!$documents && !$input->getOption('allow-empty')) throw new \RuntimeException('No documents found. Use --allow-empty only to deliberately clear the index.');
                $summary = $this->engine->synchronize($documents,(bool)$input->getOption('dry-run'),static function(int $n) use ($output): void { $output->writeln('Indexed '.$n.' sections.'); });
                $output->writeln(json_encode($summary,JSON_THROW_ON_ERROR));
                unset($documents);
            }
            if ($input->getOption('music-only') || $this->engine->musicEnabled) {
                $music = $this->sources->musicDocuments();
                if (!$music && !$input->getOption('allow-empty')) throw new \RuntimeException('No songs found. Refusing to empty the music index.');
                $summary = $this->engine->synchronizeMusic($music, (bool) $input->getOption('dry-run'));
                $output->writeln('Music: '.json_encode($summary, JSON_THROW_ON_ERROR));
            }
            return Command::SUCCESS;
        } finally { flock($lock,LOCK_UN); fclose($lock); }
    }
}
