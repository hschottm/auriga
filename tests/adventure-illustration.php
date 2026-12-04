<?php
// Pure convention checks; no Contao installation or database required.
require __DIR__ . '/../src/AdventureIllustration.php';
use Hschottm\AurigaBundle\AdventureIllustration;
$cases = [
    ['files/auriga/archiv', '84', 'files/auriga/archiv/ptw/084/ptw_084.webp'],
    ['files/auriga/archiv/', '2', 'files/auriga/archiv/ptw/002/ptw_002.webp'],
    ['files/auriga/archiv', '084', 'files/auriga/archiv/ptw/084/ptw_084.webp'],
    ['files/auriga/archiv', '../84', null],
    ['files/auriga/archiv', '0', null],
    ['files/auriga/archiv', '84abc', null],
    ['/etc', '84', null],
    ['files/../private', '84', null],
];
foreach ($cases as [$root, $number, $expected]) {
    if (AdventureIllustration::archivePath($root, $number) !== $expected) {
        throw new RuntimeException('Unexpected archive path for ' . $root . ' / ' . $number);
    }
}
echo "OK: adventure numbers, padding, root normalization and invalid paths.\n";

if (AdventureIllustration::archivePath('files/archive', '1', true) !== 'files/archive/ptw/001/ptw_001_compact.webp') throw new RuntimeException('Compact path failed');
