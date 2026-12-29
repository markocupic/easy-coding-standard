# EasyCodingStandard configurations

This package includes some custom sniffers for Markocupic projects..

## Installation

Add the package to your Contao installation via Composer:

```bash
composer require markocupic/easy-coding-standard --dev
```

## Usage

Create a file named `ecs.php` in the root directory of your project.

```php
<?php

declare(strict_types=1);

use Markocupic\EasyCodingStandard\Set\SetList;
use Symplify\EasyCodingStandard\Config\ECSConfig;

return ECSConfig::configure()
    ->withSets([SetList::MARKOCUPIC])
    // Adjust the configuration according to your needs.
;
```

Then run the script like this:

```bash
vendor/bin/ecs check
```

## What's inside?

The package contains the following custom fixers:

| Class                                                           | Description                                                              |
|-----------------------------------------------------------------|--------------------------------------------------------------------------|
| [`DcaFieldKeyOrderFixer`](src/Fixer/DcaFieldKeyOrderFixer.php)  | Sorts the keys of the field definitions in Contao DCA files (optional). |

The package contains the following custom sniffs:

| Class                                            | Description                                |
|--------------------------------------------------|--------------------------------------------|
| [`NoDumpSniff`](src/Sniffs/NoDumpSniff.php)      | Prevents using dump() statements.          |
| [`NoExitOrDieSniff`](src/Sniffs/NoExitOrDieSniff.php) | Prevents using exit() or die() statements. |
| [`NoMailSniff`](src/Sniffs/NoMailSniff.php)      | Prevents using mail() statements.          |

## DcaFieldKeyOrderFixer

The fixer brings the keys of every field definition in `contao/dca/*.php` into the same order
(`label`, `exclude`, `search`, …, `inputType`, …, `eval`, …, `relation`, `sql`) and sorts the keys
of the `eval` array alphabetically. It is **not** part of the set and has to be enabled explicitly:

```php
<?php

declare(strict_types=1);

use Markocupic\EasyCodingStandard\Fixer\DcaFieldKeyOrderFixer;
use Markocupic\EasyCodingStandard\Set\SetList;
use Symplify\EasyCodingStandard\Config\ECSConfig;

return ECSConfig::configure()
    ->withSets([SetList::MARKOCUPIC])
    ->withRules([DcaFieldKeyOrderFixer::class])
;
```

Before:

```php
$GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
    'sql'       => "varchar(255) NOT NULL default ''",
    'eval'      => ['tl_class' => 'w50', 'mandatory' => true],
    'inputType' => 'text',
    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
];
```

After:

```php
$GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
    'inputType' => 'text',
    'eval'      => ['mandatory' => true, 'tl_class' => 'w50'],
    'sql'       => "varchar(255) NOT NULL default ''",
];
```

What the fixer does:

- It handles all three notations: a single field (`…['fields']['title'] = [...]`), all fields
  (`…['fields'] = [...]`) and the whole DCA (`$GLOBALS['TL_DCA']['tl_example'] = ['fields' => [...]]`),
  with `[]` as well as `array()`.
- Only complete entries are moved. Comments above an entry and comments at the end of its line move with it.
- Keys that are not in the list keep their order and are placed in front of `relation` and `sql`.
- Arrays with a spread operator, with keys that are not plain strings or with duplicate keys stay
  untouched, and so do fields that are built with function calls (`array_merge()` etc.).
- The order of the fields themselves, the sub-fields of a row wizard (`eval.fields`) and all other
  parts of the DCA (`config`, `list`, `palettes`) are not changed.

The order can be configured. `*` stands for all keys that are not listed:

```php
->withConfiguredRule(DcaFieldKeyOrderFixer::class, [
    // Default: DcaFieldKeyOrderFixer::DEFAULT_FIELD_ORDER
    'field_order' => ['label', 'inputType', 'eval', '*', 'sql'],
    // Default: ['*'] (alphabetically)
    'eval_order' => ['mandatory', '*', 'tl_class'],
    // Set to false to leave the "eval" arrays untouched
    'sort_eval' => true,
    // The files to fix
    'path_pattern' => '#/contao/dca/[^/]+\.php$#',
])
```

## License

Markocupic Easy Coding Standard is licensed under the terms of the LGPLv3.
