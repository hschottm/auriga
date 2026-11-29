<?php
 
$GLOBALS['TL_LANG']['tl_broadcast']['title'] = array('Title', 'Enter the title of the broadcast.'); 
$GLOBALS['TL_LANG']['tl_broadcast']['date'] = array('Broadcast date', 'Enter the date of the broadcast.'); 
$GLOBALS['TL_LANG']['tl_broadcast']['hour'] = array('Hour', 'Enter the hour of the broadcast.'); 
$GLOBALS['TL_LANG']['tl_broadcast']['chapter']      = array('Chapter', 'Enter the chapter of the broadcast story.');
$GLOBALS['TL_LANG']['tl_broadcast']['story']      = array('Story', 'Indicates if the broadcast contains an adventure story.');
$GLOBALS['TL_LANG']['tl_broadcast']['storycontent'] = array('Adventure story', 'Enter the transcript as plain text or Markdown. Highlight people using **Name** or add links. Timestamps such as [10:42] remain visible as text.');
$GLOBALS['TL_LANG']['tl_broadcast']['special']      = array('Special broadcast', 'Indicates if the broadcast is a special broadcast.');
$GLOBALS['TL_LANG']['tl_broadcast']['length']      = array('Broadcast length', 'Enter the length of the broadcast in minutes and seconds (mm:ss).');
$GLOBALS['TL_LANG']['tl_broadcast']['complete']      = array('Broadcast is complete', 'Indicates that the recording of the broadcast contains the complete broadcast (no gaps).');
$GLOBALS['TL_LANG']['tl_broadcast']['providers']      = array('Providers', 'Select one or more providers who recorded and provided the data of the recording.');
$GLOBALS['TL_LANG']['tl_broadcast']['frequency']      = array('Frequence', 'Enter the frequence of the recording in Hertz.');
$GLOBALS['TL_LANG']['tl_broadcast']['samplerate']      = array('Samplerate', 'Enter the samplerate of the MP3 recording in kBit/sec.');
$GLOBALS['TL_LANG']['tl_broadcast']['files']      = array('Recordings', 'Select one or more recordings that represent this broadcast.');

$GLOBALS['TL_LANG']['tl_broadcast']['new']        = array('New broadcast', 'Create a new broadcast');
$GLOBALS['TL_LANG']['tl_broadcast']['show']       = array('Broadcast details', 'Show the details of broadcast ID %s');
$GLOBALS['TL_LANG']['tl_broadcast']['edit']       = array('Edit broadcast', 'Edit broadcast ID %s');
$GLOBALS['TL_LANG']['tl_broadcast']['copy']       = array('Duplicate broadcast', 'Duplicate broadcast ID %s');
$GLOBALS['TL_LANG']['tl_broadcast']['songs']       = array('Edit songs', 'Edit songs of broadcast ID %s');
$GLOBALS['TL_LANG']['tl_broadcast']['cut']        = array('Move broadcast', 'Move broadcast ID %s');
$GLOBALS['TL_LANG']['tl_broadcast']['delete']     = array('Delete broadcast', 'Delete broadcast ID %s');

$GLOBALS['TL_LANG']['tl_broadcast']['title_legend']     = 'Title settings';
$GLOBALS['TL_LANG']['tl_broadcast']['special_legend']     = 'Special settings';
$GLOBALS['TL_LANG']['tl_broadcast']['recording_legend']     = 'Recording settings';

$GLOBALS['TL_LANG']['tl_broadcast']['error_length']     = 'Please enter the length in mm:ss';
$GLOBALS['TL_LANG']['tl_broadcast']['tstamp']     = array('Revision date', 'Revision date of the broadcast');
$GLOBALS['TL_LANG']['tl_broadcast']['import']     = array('Import', 'Import');


$GLOBALS['TL_LANG']['tl_broadcast']['routeAlias'] = ['URL alias', 'Optional, e.g. 6902s1. Leave empty for automatic adventure/episode numbering and special-broadcast suffixes. Applies to all hours on the same broadcast date.'];
