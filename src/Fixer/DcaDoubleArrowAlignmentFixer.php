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

namespace Markocupic\EasyCodingStandard\Fixer;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\Operator\BinaryOperatorSpacesFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * Aligns the double arrows of the arrays in Contao DCA files (contao/dca/*.php),
 * as it is common in Contao. All other files are not touched.
 *
 * The fixer replaces the BinaryOperatorSpacesFixer for the DCA files: the set
 * skips the BinaryOperatorSpacesFixer and the DuplicateSpacesSniff for contao/dca,
 * because both would remove the alignment again.
 */
final class DcaDoubleArrowAlignmentFixer extends AbstractFixer
{
    /**
     * Skip pattern for the rules that conflict with the alignment (see config/contao.php).
     */
    public const SKIP_PATTERN = '*/contao/dca/*';

    public function getName(): string
    {
        return 'Markocupic/dca_double_arrow_alignment';
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'The double arrows of the arrays in a Contao DCA file must be aligned.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php

                        $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                            'inputType' => 'text',
                            'eval' => ['maxlength' => 255],
                            'sql' => "varchar(255) NOT NULL default ''",
                        ];

                        PHP,
                ),
            ],
        );
    }

    /**
     * Must run after the DcaFieldKeyOrderFixer (the order of the keys changes the alignment).
     * Same priority as the BinaryOperatorSpacesFixer.
     */
    public function getPriority(): int
    {
        return -32;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return true;
    }

    public function supports(\SplFileInfo $file): bool
    {
        $path = str_replace('\\', '/', $file->getPathname());

        return 1 === preg_match(DcaFieldKeyOrderFixer::DEFAULT_PATH_PATTERN, $path);
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $fixer = new BinaryOperatorSpacesFixer();

        // All other binary operators get a single space, as everywhere else
        $fixer->configure([
            'default' => 'single_space',
            'operators' => ['=>' => 'align_single_space_minimal'],
        ]);

        if ($fixer->isCandidate($tokens)) {
            $fixer->fix($file, $tokens);
        }
    }
}
