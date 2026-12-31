<?php declare(strict_types=1);
/**
 * This file is part of the Slugger package
 * https://github.com/resist/slugger
 *
 * (c) 2026 resist | https://resist.hu
 */

namespace resist\Slugger;

use RuntimeException;
use Symfony\Component\String\AbstractUnicodeString;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\String\UnicodeString;
use function Symfony\Component\String\u;

/**
 * Symfony slugger wrapper with a readable, file name friendly customSlug()
 */
final class Slugger implements SluggerInterface
{
    /** Hungarian accented letters, to keep them in customSlug() via $allowedChars */
    public const string HUNGARIAN_ACCENTS = 'áéíóöőúüűÁÉÍÓÖŐÚÜŰ';

    public function __construct(
        private readonly SluggerInterface $asciiSlugger,
    )
    {
    }

    /**
     * Symfony's slug, delegated to the wrapped slugger (typically AsciiSlugger)
     */
    public function slug(string $string, string $separator = '-', ?string $locale = null): AbstractUnicodeString
    {
        return $this->asciiSlugger->slug($string, $separator, $locale);
    }

    /**
     * Readable slug, typically for file names: keeps letters, digits and the explicitly allowed characters.
     *
     * Steps:
     * 1. Every non-ASCII character that is not in $allowedChars is transliterated to ASCII by Symfony String
     *    (`Á` → `A`, `ß` → `ss`, Cyrillic → Latin). Characters with no ASCII equivalent are dropped.
     * 2. Every run of characters that are neither letters, digits nor in $allowedChars is replaced by a single
     *    $replacement (an empty replacement drops them).
     * 3. Runs of spaces are collapsed to one space, then spaces, `-` and $replacement are trimmed from both ends.
     * 4. Optionally converted to lowercase (multibyte safe, so kept accents are lowercased too).
     *
     * Without allowed characters and lowercasing, it is the same as slug(): Symfony's ASCII slugger.
     *
     * Examples with $allowedChars = '. _-', $replacement = '':
     * `Árvíztűrő tükörfúrógép / Ház: 2.0` → `Arvizturo tukorfurogep Haz 2.0`, and with accents kept
     * (`$allowedChars = self::HUNGARIAN_ACCENTS.'. _-'`) → `Árvíztűrő tükörfúrógép Ház 2.0`.
     *
     * @param string $string Input text
     * @param string $allowedChars Literal characters to keep as they are (not a regex: `.`, `-`, `]` etc. are safe)
     * @param string $replacement Inserted in place of each run of disallowed characters
     * @param bool $convertToLowercase Lowercase the result
     * @throws RuntimeException On a PCRE failure (e.g. invalid UTF-8 input)
     */
    public function customSlug(string $string, string $allowedChars = '', string $replacement = '-', bool $convertToLowercase = false): AbstractUnicodeString
    {
        if ($allowedChars === '' && $convertToLowercase === false) {
            return $this->slug($string, $replacement);
        }

        $allowed = mb_str_split($allowedChars);

        $transliterated = preg_replace_callback(
            '/[^\x00-\x7F]/u',
            static fn (array $match): string => in_array($match[0], $allowed, true) ? $match[0] : u($match[0])->ascii()->toString(),
            trim($string),
        ) ?? throw new RuntimeException(preg_last_error_msg());

        $allowedClass = preg_quote($allowedChars, '/');
        $result = preg_replace('/[^\pL\pN'.$allowedClass.']+/u', $replacement, $transliterated)
            ?? throw new RuntimeException(preg_last_error_msg());
        $result = preg_replace('/ {2,}/', ' ', $result) ?? throw new RuntimeException(preg_last_error_msg());
        $result = trim($result, " -".$replacement);

        if ($convertToLowercase) {
            $result = mb_strtolower($result);
        }

        return new UnicodeString($result);
    }
}
