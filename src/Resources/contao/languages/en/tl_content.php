<?php
 
$GLOBALS['TL_LANG']['tl_content']['jumpTo_song']      = array('Song redirect page', 'Please choose the page to which visitors will be redirected when clicking a link to a song.');
$GLOBALS['TL_LANG']['tl_content']['redirect_legend']      = 'Redirect settings';
$GLOBALS['TL_LANG']['tl_content']['special_legend']      = 'Song type settings';
$GLOBALS['TL_LANG']['tl_content']['special_type']      = array('Song type', 'Please select the song type that should by shown.');


$GLOBALS['TL_LANG']['tl_content']['auriga_browser_legend'] = 'MediafileBrowser';
$GLOBALS['TL_LANG']['tl_content']['aurigaBrowserRoot'] = ['Root directory', 'Select the root folder. Protect this element or its page with member groups if files must not be publicly available.'];
$GLOBALS['TL_LANG']['tl_content']['aurigaBrowser'] = [
    'name' => 'Filename',
    'modified' => 'Modified',
    'size' => 'Size',
    'parent' => 'Parent directory',
    'empty' => 'This directory is empty.',
    'unavailable' => 'The root directory is unavailable.',
    'folder' => 'Folder',
    'file' => 'File',
];

$GLOBALS['TL_LANG']['tl_content']['aurigaBrowserExtensions'] = ['Allowed file types', 'Comma-separated extensions, e.g. mp3,m4a,flac. Also enforced for download and playback requests.'];

$GLOBALS['TL_LANG']['tl_content']['aurigaBrowserGroups'] = ['Member groups for private files', 'Only logged-in members of these groups may play or download private files. No selection means access is denied.'];
$GLOBALS['TL_LANG']['tl_content']['aurigaBrowser']['actions'] = 'Play / Download';
$GLOBALS['TL_LANG']['tl_content']['aurigaBrowser']['download'] = 'Download';
$GLOBALS['TL_LANG']['tl_content']['aurigaBrowser']['locked'] = 'Authorized members only';
$GLOBALS['TL_LANG']['tl_content']['aurigaBrowser']['play'] = 'Play';

$GLOBALS['TL_LANG']['tl_content']['aurigaBrowser']['title'] = 'Title';

$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters'] = ['previous' => 'Previous segment', 'next' => 'Next segment', 'list' => 'Segments / chapter marks'];
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['play'] = 'Play';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['pause'] = 'Pause';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['mute'] = 'Mute';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['position'] = 'Playback position';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['volume'] = 'Volume';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['loading'] = 'Loading …';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['error'] = 'Playback failed. Please retry or reload the page.';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['mode'] = 'Playback version';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['full'] = 'Full broadcast';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['story'] = 'Story only';
$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['preferenceError'] = 'Your preference could not be saved. Please select it again or reload the page.';

$GLOBALS['TL_LANG']['tl_content']['aurigaAudioChapters']['adventure'] = [
    'volume' => 'Volume', 'heading' => 'Listen to the entire adventure', 'chapter' => 'Chapter', 'missing' => 'Missing or incomplete chapters',
    'play' => 'Play', 'resume' => 'Resume', 'pause' => 'Pause', 'restart' => 'Start over',
    'previous' => 'Previous chapter', 'next' => 'Next chapter', 'back' => 'Back 15 seconds', 'forward' => 'Forward 15 seconds',
    'seek' => 'Playback position', 'error' => 'Playback interrupted. Try again or choose another chapter.',
    'saveError' => 'Could not save your position. Please check your login.',
];
