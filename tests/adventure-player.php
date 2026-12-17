<?php

use Hschottm\AurigaBundle\AdventurePlayer;
use Hschottm\AurigaBundle\AudioChapters;

require_once __DIR__.'/../src/AdventurePlayer.php';
require_once __DIR__.'/../src/AudioChapters.php';

function recording(int $chapter, int $hour, bool $enabled = true): array
{
    $story = AudioChapters::parseStory('[{"start":"00:01","end":"00:02","title":"A"},{"start":"00:04","end":"00:05","title":"B"}]');
    return ['chapter' => $chapter, 'hour' => $hour, 'isSpecial' => false, 'isStory' => true,
        'audioStories' => $enabled ? [$story, $story] : [], 'audio' => ["c$chapter-$hour.wav", 'alt.wav']];
}

$rows = [recording(4, 2), recording(3, 1, false), recording(1, 1), recording(4, 1),
    ['isSpecial' => true] + recording(5, 1), ['isStory' => false] + recording(1, 2, false)];
$list = AdventurePlayer::playlist($rows);
if ($list['missing'] !== [2,3] || $list['duration'] != 6 || $list['chapters'][1]['offset'] != 2
    || array_column($list['chapters'][1]['parts'], 'url') !== ['c4-1.wav', 'c4-2.wav']
    || AdventurePlayer::playlist([recording(1, 1, false)]) !== []) {
    throw new RuntimeException('Unexpected playlist');
}
echo "OK: chronological order, multiple hours, alternative recordings, gaps and empty playlists\n";
