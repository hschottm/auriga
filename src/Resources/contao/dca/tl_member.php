<?php

// Managed by the frontend player; no backend/member form exposure required.
$GLOBALS['TL_DCA']['tl_member']['fields']['aurigaPlaybackMode'] = [
    'sql' => "varchar(5) NOT NULL default 'full'",
];

$GLOBALS['TL_DCA']['tl_member']['fields']['aurigaStoryProgress'] = [
    'sql' => 'text NULL',
];
