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

namespace Markocupic\EasyCodingStandard\Tests\Fixer;

use Markocupic\EasyCodingStandard\Fixer\DcaFieldKeyOrderFixer;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DcaFieldKeyOrderFixerTest extends TestCase
{
    private const DCA_FILE = '/project/contao/dca/tl_example.php';

    #[DataProvider('provideFixCases')]
    public function testFix(string $expected, string|null $input = null): void
    {
        $input ??= $expected;

        $this->assertSame($expected, $this->fix($input));

        // The result must be stable
        $this->assertSame($expected, $this->fix($expected));
    }

    public static function provideFixCases(): iterable
    {
        yield 'single field' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
                    'exclude'   => true,
                    'search'    => true,
                    'inputType' => 'text',
                    'eval'      => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
                    'sql'       => "varchar(255) NOT NULL default ''",
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    'sql'       => "varchar(255) NOT NULL default ''",
                    'search'    => true,
                    'eval'      => ['tl_class' => 'w50', 'mandatory' => true, 'maxlength' => 255],
                    'inputType' => 'text',
                    'exclude'   => true,
                    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
                ];

                PHP,
        ];

        yield 'already sorted' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
                    'inputType' => 'text',
                    'eval'      => ['mandatory' => true],
                    'sql'       => "varchar(255) NOT NULL default ''",
                ];

                PHP,
        ];

        yield 'all fields at once' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields'] = [
                    'id'    => ['search' => true, 'sql' => 'int(10) unsigned NOT NULL auto_increment'],
                    'title' => [
                        'inputType' => 'text',
                        'sql'       => "varchar(255) NOT NULL default ''",
                    ],
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields'] = [
                    'id'    => ['sql' => 'int(10) unsigned NOT NULL auto_increment', 'search' => true],
                    'title' => [
                        'sql'       => "varchar(255) NOT NULL default ''",
                        'inputType' => 'text',
                    ],
                ];

                PHP,
        ];

        yield 'whole dca, only the fields are sorted' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example'] = [
                    'config' => [
                        'sql'           => ['keys' => ['id' => 'primary']],
                        'dataContainer' => DC_Table::class,
                    ],
                    'list' => [
                        'sorting' => ['mode' => 1, 'fields' => ['title'], 'flag' => 1],
                    ],
                    'fields' => [
                        'title' => array(
                            'inputType' => 'text',
                            'eval' => array('mandatory' => true, 'tl_class' => 'w50'),
                            'sql' => "varchar(255) NOT NULL default ''",
                        ),
                    ],
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example'] = [
                    'config' => [
                        'sql'           => ['keys' => ['id' => 'primary']],
                        'dataContainer' => DC_Table::class,
                    ],
                    'list' => [
                        'sorting' => ['mode' => 1, 'fields' => ['title'], 'flag' => 1],
                    ],
                    'fields' => [
                        'title' => array(
                            'sql' => "varchar(255) NOT NULL default ''",
                            'eval' => array('tl_class' => 'w50', 'mandatory' => true),
                            'inputType' => 'text',
                        ),
                    ],
                ];

                PHP,
        ];

        yield 'comments move with their entry' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'], // The label
                    /*
                     * The widget
                     */
                    'inputType' => 'text',
                    'eval'      => ['mandatory' => true /* required */, 'tl_class' => 'w50'],
                    // The column
                    'sql'       => "varchar(255) NOT NULL default ''", // Must not be NULL
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    // The column
                    'sql'       => "varchar(255) NOT NULL default ''", // Must not be NULL
                    'eval'      => ['tl_class' => 'w50', 'mandatory' => true /* required */],
                    /*
                     * The widget
                     */
                    'inputType' => 'text',
                    'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'], // The label
                ];

                PHP,
        ];

        yield 'missing trailing comma' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    'inputType' => 'text',
                    'sql'       => "varchar(255) NOT NULL default ''" // The column
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                    'sql'       => "varchar(255) NOT NULL default ''", // The column
                    'inputType' => 'text'
                ];

                PHP,
        ];

        yield 'unknown keys keep their order in front of relation and sql' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['author'] = [
                    'inputType'  => 'select',
                    'foreignKey' => 'tl_user.name',
                    'zzz'        => 1,
                    'aaa'        => 2,
                    'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
                    'sql'        => 'int(10) unsigned NOT NULL default 0',
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['author'] = [
                    'zzz'        => 1,
                    'sql'        => 'int(10) unsigned NOT NULL default 0',
                    'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
                    'aaa'        => 2,
                    'foreignKey' => 'tl_user.name',
                    'inputType'  => 'select',
                ];

                PHP,
        ];

        yield 'closures, nested arrays and function calls' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['type'] = [
                    'inputType'        => 'select',
                    'options_callback' => static function (): array {
                        return ['a' => 'A', 'b' => 'B'];
                    },
                    'default'          => strtotime(date('Y-m-d', time())),
                    'eval'             => ['fields' => ['b' => ['sql' => 'x', 'label' => 'y'], 'a' => []], 'tl_class' => 'clr'],
                    'save_callback'    => [[Foo::class, 'bar'], fn ($v) => trim($v, " ,[]")],
                    'sql'              => ['type' => 'string', 'length' => 32, 'default' => "a,b"],
                ];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['type'] = [
                    'sql'              => ['type' => 'string', 'length' => 32, 'default' => "a,b"],
                    'save_callback'    => [[Foo::class, 'bar'], fn ($v) => trim($v, " ,[]")],
                    'eval'             => ['tl_class' => 'clr', 'fields' => ['b' => ['sql' => 'x', 'label' => 'y'], 'a' => []]],
                    'default'          => strtotime(date('Y-m-d', time())),
                    'options_callback' => static function (): array {
                        return ['a' => 'A', 'b' => 'B'];
                    },
                    'inputType'        => 'select',
                ];

                PHP,
        ];

        yield 'eval assigned separately' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title']['eval'] = ['doNotCopy' => true, 'tl_class' => 'clr'];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA']['tl_example']['fields']['title']['eval'] = ['tl_class' => 'clr', 'doNotCopy' => true];

                PHP,
        ];

        yield 'dynamic table and field names' => [
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA'][$table]['fields'][$name.'_alt'] = ['inputType' => 'text', 'sql' => 'text NULL'];

                PHP,
            <<<'PHP'
                <?php

                $GLOBALS['TL_DCA'][$table]['fields'][$name.'_alt'] = ['sql' => 'text NULL', 'inputType' => 'text'];

                PHP,
        ];

        yield 'arrays that are not fully understood stay untouched' => [
            <<<'PHP'
                <?php

                // Spread operator
                $GLOBALS['TL_DCA']['tl_example']['fields']['a'] = [...$base, 'sql' => 'text NULL', 'inputType' => 'text'];

                // Constant as key
                $GLOBALS['TL_DCA']['tl_example']['fields']['b'] = [self::SQL => 'text NULL', 'inputType' => 'text'];

                // Duplicate key
                $GLOBALS['TL_DCA']['tl_example']['fields']['c'] = ['sql' => 'text NULL', 'inputType' => 'text', 'sql' => 'blob NULL'];

                // Not a plain array
                $GLOBALS['TL_DCA']['tl_example']['fields']['d'] = array_merge($base, ['sql' => 'text NULL', 'inputType' => 'text']);
                $GLOBALS['TL_DCA']['tl_example']['fields']['e'] += ['sql' => 'text NULL', 'inputType' => 'text'];

                // Other parts of the DCA and other variables
                $GLOBALS['TL_DCA']['tl_example']['config'] = ['sql' => ['keys' => ['id' => 'primary']], 'label' => 'x'];
                $GLOBALS['TL_DCA']['tl_example']['list']['sorting']['fields']['x'] = ['sql' => 1, 'label' => 2];
                $GLOBALS['TL_LANG']['tl_example']['fields']['x'] = ['sql' => 1, 'label' => 2];
                $fields['title'] = ['sql' => 'text NULL', 'inputType' => 'text'];

                PHP,
        ];
    }

    public function testDoesNotFixFilesOutsideTheDcaFolder(): void
    {
        $code = "<?php\n\n\$GLOBALS['TL_DCA']['tl_example']['fields']['title'] = ['sql' => 'text NULL', 'inputType' => 'text'];\n";

        $this->assertSame($code, $this->fix($code, [], '/project/src/Foo.php'));
        $this->assertSame($code, $this->fix($code, [], '/project/contao/config/config.php'));
        $this->assertNotSame($code, $this->fix($code, [], 'C:\\project\\contao\\dca\\tl_example.php'));
        $this->assertNotSame($code, $this->fix($code, [], '/project/src/Resources/contao/dca/tl_example.php'));

        // Relative paths, as passed by "ecs check contao"
        $this->assertNotSame($code, $this->fix($code, [], 'contao/dca/tl_example.php'));
        $this->assertNotSame($code, $this->fix($code, [], 'contao\\dca\\tl_example.php'));
        $this->assertNotSame($code, $this->fix($code, [], './contao/dca/tl_example.php'));
        $this->assertSame($code, $this->fix($code, [], 'my-contao/dca/tl_example.php'));
        $this->assertSame($code, $this->fix($code, [], 'contao/dca/sub/tl_example.php'));
    }

    public function testTheOrderIsConfigurable(): void
    {
        $code = "<?php\n\n\$GLOBALS['TL_DCA']['tl_example']['fields']['title'] = ['label' => 'x', 'inputType' => 'text', 'eval' => ['tl_class' => 'w50', 'mandatory' => true, 'alwaysSave' => true], 'sql' => 'text NULL'];\n";

        $this->assertSame(
            "<?php\n\n\$GLOBALS['TL_DCA']['tl_example']['fields']['title'] = ['sql' => 'text NULL', 'label' => 'x', 'inputType' => 'text', 'eval' => ['mandatory' => true, 'alwaysSave' => true, 'tl_class' => 'w50']];\n",
            $this->fix($code, [
                'field_order' => ['sql', DcaFieldKeyOrderFixer::OTHER_KEYS],
                'eval_order' => ['mandatory', DcaFieldKeyOrderFixer::OTHER_KEYS, 'tl_class'],
            ]),
        );

        // The "eval" array stays untouched
        $this->assertSame(
            "<?php\n\n\$GLOBALS['TL_DCA']['tl_example']['fields']['title'] = ['label' => 'x', 'inputType' => 'text', 'eval' => ['tl_class' => 'w50', 'mandatory' => true, 'alwaysSave' => true], 'sql' => 'text NULL'];\n",
            $this->fix($code, ['sort_eval' => false]),
        );
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function fix(string $code, array $configuration = [], string $file = self::DCA_FILE): string
    {
        Tokens::clearCache();

        $fixer = new DcaFieldKeyOrderFixer();
        $fixer->configure($configuration);

        $tokens = Tokens::fromCode($code);
        $fileInfo = new \SplFileInfo($file);

        if ($fixer->supports($fileInfo) && $fixer->isCandidate($tokens)) {
            $fixer->fix($fileInfo, $tokens);
        }

        return $tokens->generateCode();
    }
}
