<?php

declare(strict_types=1);

/*
 * This file is part of Easy Coding Standard.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license LGPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/easy-coding-standard
 */

use Markocupic\EasyCodingStandard\Fixer\DcaDoubleArrowAlignmentFixer;
use Markocupic\EasyCodingStandard\Fixer\DcaFieldKeyOrderFixer;
use Markocupic\EasyCodingStandard\Sniffs\NoDumpSniff;
use Markocupic\EasyCodingStandard\Sniffs\NoMailSniff;
use Markocupic\EasyCodingStandard\Sniffs\NoExitOrDieSniff;
use PhpCsFixer\Fixer\Operator\BinaryOperatorSpacesFixer;
use SlevomatCodingStandard\Sniffs\Whitespaces\DuplicateSpacesSniff;
use Symplify\EasyCodingStandard\Config\ECSConfig;

return ECSConfig::configure()
    ->withRules([
        DcaDoubleArrowAlignmentFixer::class,
        DcaFieldKeyOrderFixer::class,
        NoDumpSniff::class,
        NoMailSniff::class,
        NoExitOrDieSniff::class,
    ])
    // The double arrows of the DCA files are aligned by the DcaDoubleArrowAlignmentFixer:
    // skip the rules that would remove the alignment again.
    ->withSkip([
        BinaryOperatorSpacesFixer::class => [DcaDoubleArrowAlignmentFixer::SKIP_PATTERN],
        DuplicateSpacesSniff::class => [DcaDoubleArrowAlignmentFixer::SKIP_PATTERN],
    ]);
