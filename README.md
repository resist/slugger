# Slugger

<img src="https://structure.hu/img/resist.png" alt="" align="left" height="70">

__Readable slugger and Symfony slugger wrapper__  
[github.com/resist/slugger](https://github.com/resist/slugger/)  
© resist

---

[![Tests](https://github.com/resist/slugger/actions/workflows/tests.yml/badge.svg)](https://github.com/resist/slugger/actions/workflows/tests.yml)
[![PHPStan](https://github.com/resist/slugger/actions/workflows/phpstan.yml/badge.svg)](https://github.com/resist/slugger/actions/workflows/phpstan.yml)

---

Wraps a Symfony slugger, and adds `customSlug()`: a readable slug, typically for file names,
that keeps letters, digits and the characters you allow (e.g. spaces, dots, accents).

## Install

```shell
composer require resist/slugger
```

Requires PHP 8.5+, mbstring and Symfony String 8.2+.

## Usage

Register the service (with Symfony autowiring, the framework's `AsciiSlugger` is injected):

```yaml
# config/services.yaml

resist\Slugger\Slugger:
```

Or create it directly:

```php
use resist\Slugger\Slugger;
use Symfony\Component\String\Slugger\AsciiSlugger;

$slugger = new Slugger(new AsciiSlugger());

$slugger->slug('Árvíztűrő tükörfúrógép');                                   // 'Arvizturo-tukorfurogep'
$slugger->customSlug('Árvíztűrő tükörfúrógép / Ház: 2.0', '. _-', '');      // 'Arvizturo tukorfurogep Haz 2.0'
$slugger->customSlug('Árvíztűrő tükörfúrógép / Ház: 2.0',
    Slugger::HUNGARIAN_ACCENTS . '. _-', '');                               // 'Árvíztűrő tükörfúrógép Ház 2.0'
$slugger->customSlug('Beam #3 (rev.2)', '. _-', '');                         // 'Beam 3 rev.2'
$slugger->customSlug('ÁRVÍZ', Slugger::HUNGARIAN_ACCENTS, '-', true);       // 'árvíz'
```

Both methods return a Symfony `AbstractUnicodeString`.

```php
slug(string $string, string $separator = '-', ?string $locale = null): AbstractUnicodeString
customSlug(string $string, string $allowedChars = '', string $replacement = '-', bool $convertToLowercase = false): AbstractUnicodeString
```

- `slug()`: delegated to the wrapped slugger, so `Slugger` can replace `SluggerInterface` anywhere.
- `$allowedChars`: literal characters to keep as they are. Not a regex: `.`, `-`, `]`, `\` are safe.
- `$replacement`: inserted in place of each run of disallowed characters; `''` drops them.
- `Slugger::HUNGARIAN_ACCENTS`: `áéíóöőúüűÁÉÍÓÖŐÚÜŰ`, to keep Hungarian accents.

### customSlug() steps

0. The input and `$allowedChars` are normalized to NFC, so decomposed accents (e.g. macOS file names) are kept too.
1. Every non-ASCII character that is not allowed is transliterated to ASCII by Symfony String
   (`Á` → `A`, `ß` → `ss`, Cyrillic → Latin). Characters with no ASCII equivalent are dropped.
2. Every run of characters that are neither letters, digits nor allowed is replaced by a single `$replacement`.
3. Runs of spaces are collapsed to one space, then spaces, `-` and `$replacement` are trimmed from both ends.
4. Optionally converted to lowercase (multibyte safe, so kept accents are lowercased too).

Without allowed characters and lowercasing, `customSlug()` is the same as `slug()`.

## Limitations

- Allowed characters are kept even if they are unsafe in file names (e.g. `/`, `:`), so only allow what you need.
- The result is not length limited, and can be empty (e.g. for `'???'`).
- Invalid UTF-8 input throws `RuntimeException`.

## Tests

```shell
composer test
composer phpstan
```
