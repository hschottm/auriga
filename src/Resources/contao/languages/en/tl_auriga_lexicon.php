<?php
$GLOBALS['TL_LANG']['tl_auriga_lexicon'] = [
 'term'=>['Term','Name of the person, place or term.'],
 'alias'=>['Alias','Leave empty to generate an alias automatically. Avoid changing aliases that are already linked.'],
 'description'=>['Description','Supports Markdown: **bold**, headings, lists and [links](URL).'],
 'published'=>['Published','Display this entry in the frontend.'],
 'term_legend'=>'Term and linking', 'description_legend'=>'Description', 'publish_legend'=>'Publishing',
 'invalidAlias'=>'Use lowercase letters a–z, digits, hyphens and underscores, starting with a letter or digit.',
 'duplicateAlias'=>'This alias is already in use.',
 'back'=>'Back to the lexicon', 'empty'=>'No lexicon entries available yet.',
];

$GLOBALS['TL_LANG']['tl_auriga_lexicon']['markdownFile'] = ['Markdown file', 'Select the Markdown file for this entry. Relative links to assigned Markdown files become page links. Existing descriptions remain available until a file is selected.'];
$GLOBALS['TL_LANG']['tl_auriga_lexicon']['fileUnavailable'] = 'The description is currently unavailable.';

$GLOBALS['TL_LANG']['tl_auriga_lexicon']['sectionEmpty'] = 'No entries.';

$GLOBALS['TL_LANG']['tl_auriga_lexicon']['cloudShow'] = 'Show 3D cloud';
$GLOBALS['TL_LANG']['tl_auriga_lexicon']['cloudList'] = 'Show list';
$GLOBALS['TL_LANG']['tl_auriga_lexicon']['cloudPause'] = 'Pause rotation';
$GLOBALS['TL_LANG']['tl_auriga_lexicon']['cloudResume'] = 'Start rotation';
$GLOBALS['TL_LANG']['tl_auriga_lexicon']['cloudLabel'] = 'Lexicon as a 3D tag cloud';
