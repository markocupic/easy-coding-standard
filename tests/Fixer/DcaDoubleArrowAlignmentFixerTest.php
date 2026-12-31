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

use Markocupic\EasyCodingStandard\Fixer\DcaDoubleArrowAlignmentFixer;
use Markocupic\EasyCodingStandard\Fixer\DcaFieldKeyOrderFixer;
use PhpCsFixer\Tokenizer\Tokens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DcaDoubleArrowAlignmentFixerTest extends TestCase
{
    private const ALIGNED = <<<'PHP'
        <?php

        $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
            'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
            'inputType' => 'text',
            'eval'      => ['mandatory' => true, 'maxlength' => 255],
            'sql'       => "varchar(255) NOT NULL default ''",
        ];

        PHP;

    private const NOT_ALIGNED = <<<'PHP'
        <?php

        $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
            'label' => &$GLOBALS['TL_LANG']['tl_example']['title'],
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255],
            'sql' => "varchar(255) NOT NULL default ''",
        ];

        PHP;

    /**
     * ECS passes the paths as given on the command line (absolute or relative, Windows or Unix).
     */
    #[DataProvider('provideDcaFiles')]
    public function testAlignsTheDoubleArrowsOfDcaFiles(string $path): void
    {
        $this->assertSame(self::ALIGNED, $this->fix(self::NOT_ALIGNED, $path));

        // The result must be stable
        $this->assertSame(self::ALIGNED, $this->fix(self::ALIGNED, $path));
    }

    public static function provideDcaFiles(): iterable
    {
        yield 'absolute path' => ['/project/contao/dca/tl_example.php'];

        yield 'relative path' => ['contao/dca/tl_example.php'];

        yield 'windows path' => ['C:\project\vendor\acme\bundle\contao\dca\tl_example.php'];
    }

    #[DataProvider('provideOtherFiles')]
    public function testDoesNotTouchOtherFiles(string $path): void
    {
        $this->assertSame(self::NOT_ALIGNED, $this->fix(self::NOT_ALIGNED, $path));
        $this->assertSame(self::ALIGNED, $this->fix(self::ALIGNED, $path));
    }

    public static function provideOtherFiles(): iterable
    {
        yield 'config' => ['/project/contao/config/config.php'];

        yield 'language file' => ['/project/contao/languages/en/tl_example.php'];

        yield 'source file' => ['/project/src/DataContainer/Example.php'];

        yield 'sub folder of the DCA folder' => ['/project/contao/dca/sub/tl_example.php'];
    }

    public function testUsesASingleSpaceForOtherOperators(): void
    {
        $input = <<<'PHP'
            <?php

            $GLOBALS['TL_DCA']['tl_example']['config']['enableVersioning']   =   true;
            $a = 1+2;

            PHP;

        $expected = <<<'PHP'
            <?php

            $GLOBALS['TL_DCA']['tl_example']['config']['enableVersioning'] = true;
            $a = 1 + 2;

            PHP;

        $this->assertSame($expected, $this->fix($input, '/project/contao/dca/tl_example.php'));
    }

    public function testRunsAfterTheDcaFieldKeyOrderFixer(): void
    {
        // The higher the priority, the earlier a fixer runs
        $this->assertGreaterThan((new DcaDoubleArrowAlignmentFixer())->getPriority(), (new DcaFieldKeyOrderFixer())->getPriority());
    }

    public function testTheSetSkipsTheConflictingRulesForDcaFiles(): void
    {
        $config = file_get_contents(__DIR__.'/../../config/contao.php');

        $this->assertStringContainsString('BinaryOperatorSpacesFixer::class => [DcaDoubleArrowAlignmentFixer::SKIP_PATTERN]', $config);
        $this->assertStringContainsString('DuplicateSpacesSniff::class => [DcaDoubleArrowAlignmentFixer::SKIP_PATTERN]', $config);
    }

    private function fix(string $code, string $path): string
    {
        $fixer = new DcaDoubleArrowAlignmentFixer();
        $file = new \SplFileInfo($path);

        Tokens::clearCache();
        $tokens = Tokens::fromCode($code);

        if ($fixer->supports($file) && $fixer->isCandidate($tokens)) {
            $fixer->fix($file, $tokens);
        }

        return $tokens->generateCode();
    }
}
