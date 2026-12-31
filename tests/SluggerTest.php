<?php declare(strict_types=1);

use resist\Slugger\Slugger;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$slugger = new Slugger(new AsciiSlugger());

// slug(): Symfony's ASCII slugger
Assert::same('Arvizturo-tukorfurogep', $slugger->slug('Árvíztűrő tükörfúrógép')->toString());
Assert::same('a_b', $slugger->slug('a b', '_')->toString());

// customSlug(): [input, allowed chars, replacement, lowercase, expected]
$cases = [
    ['valid string', '', '-', true, 'valid-string'],
    ['valid string', ' ', '-', true, 'valid string'],
    ['@valid string?', ' @', '_', false, '@valid string'],
    ['@ÁRVÍZTŰRŐTÜKÖRFÚRÓGÉP', '', '-', true, 'arvizturotukorfurogep'],
    ['ÁRVÍZTŰRŐTÜKÖRFÚRÓGÉP?', '', '-', true, 'arvizturotukorfurogep'],
    ['Á@RVÍZTŰRŐTÜKÖRFÚRÓGÉP', '', '-', true, 'a-rvizturotukorfurogep'],
    ['ÁRVÍZTŰRŐTÜKÖRFÚRÓGÉP', '', '-', false, 'ARVIZTUROTUKORFUROGEP'],
    ['@Á:RVÍZTŰRŐTÜKÖRFÚRÓGÉP', 'ÁÍŰŐÜÖÚÓÉ', '-', false, 'Á-RVÍZTŰRŐTÜKÖRFÚRÓGÉP'],
    [' Trimmed String With Special Character_ ', '', '-', true, 'trimmed-string-with-special-character'],
    [' Trimmed String With Special Characte?r ', '', '-', true, 'trimmed-string-with-special-characte-r'],
    ['Magyar szöveg speciális karakterek tiltásával és szóközökkel. Üzbég.', ' ÁÍŰŐÜÖÚÓÉáíűőüöúóé', '', false, 'Magyar szöveg speciális karakterek tiltásával és szóközökkel Üzbég'],
    ['[ABC] a.d-2 (mód.txt', ' ÁÍŰŐÜÖÚÓÉáíűőüöúóé._-', '', false, 'ABC a.d-2 mód.txt'],
    // File names: no leftover replacement next to spaces, no double spaces
    ['Árvíztűrő tükörfúrógép / Ház: 2.0', '. _-', '', false, 'Arvizturo tukorfurogep Haz 2.0'],
    ['Árvíztűrő tükörfúrógép / Ház: 2.0', Slugger::HUNGARIAN_ACCENTS . '. _-', '', false, 'Árvíztűrő tükörfúrógép Ház 2.0'],
    ['Beam #3 (rev.2)', '. _-', '', false, 'Beam 3 rev.2'],
    ['Müller Straße – über', '. _-', '', false, 'Muller Strasse - uber'],
    ['Кран 5т', '. _-', '', false, 'Kran 5t'],
    // Kept accents are lowercased too
    ['ÁRVÍZ', Slugger::HUNGARIAN_ACCENTS, '-', true, 'árvíz'],
    // Multibyte replacement: trimming must not cut a kept accent in half
    ['BÓ!', Slugger::HUNGARIAN_ACCENTS, '–', false, 'BÓ'],
    ['!a b!', ' ', '–', false, 'a b'],
    // Decomposed (NFD) accents are normalized to NFC, so they can be kept
    ["Ha\u{0301}z", Slugger::HUNGARIAN_ACCENTS, '-', false, 'Ház'],
    ["Ha\u{0301}z", '', '-', true, 'haz'],
    // Allowed characters are literals, not regex syntax
    ['a]b\\c/d^e', ']\\^', '-', false, 'a]b\\c-d^e'],
];
foreach ($cases as [$input, $allowedChars, $replacement, $lowercase, $expected]) {
    Assert::same(
        $expected,
        $slugger->customSlug($input, $allowedChars, $replacement, $lowercase)->toString(),
        json_encode([$input, $allowedChars, $replacement, $lowercase], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
    );
}

// Invalid UTF-8
Assert::exception(
    static fn () => $slugger->customSlug("abc\xC3\x28", ' ', ''),
    RuntimeException::class,
);
