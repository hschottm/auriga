<?php

declare(strict_types=1);
namespace Hschottm\AurigaBundle\Search;

use Contao\{FilesModel, StringUtil, Validator};
use Doctrine\DBAL\Connection;
use Hschottm\AurigaBundle\MarkdownFile;

/** Index only content assigned to Auriga records, never arbitrary archive files. */
final class SearchSources
{
    public function __construct(private Connection $db, private string $projectDir, private string $uploadPath) {}

    public function musicDocuments(): array
    {
        return MusicIndex::documents($this->db);
    }

    public function documents(): array
    {
        if (!is_dir($this->projectDir.'/'.$this->uploadPath)) throw new \RuntimeException('Upload directory unavailable; refusing to prune the index.');
        $documents = [];
        $legacy = [];
        foreach ($this->db->fetchAllAssociative('SELECT pid, filename FROM tl_broadcast_file ORDER BY sorting') as $row) $legacy[$row['pid']][] = $row['filename'];
        foreach ($this->db->fetchAllAssociative('SELECT b.id, b.pid, b.`date`, b.chapter, b.hour, b.files, a.numbering, a.title FROM tl_broadcast b JOIN tl_adventure a ON a.id=b.pid ORDER BY b.id') as $row) {
            $seen = [];
            foreach (array_merge(StringUtil::deserialize($row['files'], true), $legacy[$row['id']] ?? []) as $reference) {
                $path = $this->path($reference, sprintf('Sendung ID %d, Abenteuer %s, Kapitel %s, Stunde %s', $row['id'], $row['numbering'], $row['chapter'], $row['hour']));
                if ($path === null || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp3') continue;
                $md = substr($path,0,-4).'.md';
                if (isset($seen[$md])) continue;
                $seen[$md] = true;
                // A missing archive mount must not masquerade as thousands of removed documents.
                if (!is_dir(dirname($this->projectDir.'/'.$md))) throw new \RuntimeException('Recording directory unavailable: '.dirname($md));
                if (!file_exists($this->projectDir.'/'.$md)) continue; // Recordings without transcriptions are normal.
                $text = MarkdownFile::read($this->projectDir, $this->uploadPath, $md);
                if ($text === null) throw new \RuntimeException('Unreadable or invalid Markdown: '.$md);
                $meta = ['recordId'=>(int)$row['id'], 'date'=>(string)$row['date'], 'title'=>$row['numbering'].'. '.$row['title'],
                    'adventure'=>(int)$row['numbering'], 'chapter'=>(int)$row['chapter'], 'hour'=>(int)$row['hour'], 'alias'=>''];
                array_push($documents, ...SearchDocument::story($text, $meta, $row['id'].'|'.$md));
            }
        }
        foreach ($this->db->fetchAllAssociative("SELECT id, term, alias, markdownFile FROM tl_auriga_lexicon WHERE published = '1' AND alias IS NOT NULL AND alias != '' ORDER BY id") as $row) {
            if (empty($row['markdownFile'])) continue;
            $text = '';
            if (!empty($row['markdownFile'])) {
                $path = $this->path($row['markdownFile'], 'Lexikoneintrag ID '.$row['id'].' ('.$row['term'].')');
                if ($path === null || ($text = MarkdownFile::read($this->projectDir,$this->uploadPath,$path)) === null) throw new \RuntimeException('Lexicon Markdown unavailable for record '.$row['id']);
            }
            $meta = ['recordId'=>(int)$row['id'], 'date'=>'', 'title'=>$row['term'], 'adventure'=>0, 'chapter'=>0, 'hour'=>0, 'alias'=>$row['alias']];
            array_push($documents, ...SearchDocument::lexicon($text, $meta));
        }
        return $documents;
    }

    private function path(mixed $reference, string $context): ?string
    {
        if (!is_string($reference) || $reference === '') return null;
        if (strlen($reference) === 16 || Validator::isUuid($reference)) {
            $file = FilesModel::findByUuid($reference);
            if (!$file) {
                $uuid = strlen($reference) === 16 ? StringUtil::binToUuid($reference) : $reference;
                throw new \RuntimeException($context.': Datei-UUID '.$uuid.' fehlt in tl_files. Bitte die Dateizuordnung dieses Datensatzes pruefen; eine Synchronisierung stellt alte UUIDs nicht zwingend wieder her.');
            }
            return (string)$file->path;
        }
        return $reference;
    }
}
