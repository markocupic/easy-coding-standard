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
use PhpCsFixer\Fixer\ConfigurableFixerInterface;
use PhpCsFixer\FixerConfiguration\FixerConfigurationResolver;
use PhpCsFixer\FixerConfiguration\FixerConfigurationResolverInterface;
use PhpCsFixer\FixerConfiguration\FixerOptionBuilder;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

/**
 * Sorts the keys of the field definitions in Contao DCA files (contao/dca/*.php),
 * so that every field lists "label", "inputType", "eval", "sql" etc. in the same order.
 *
 * The fixer only moves complete array entries including their comments. It never
 * changes an array it does not fully understand (spread operator, entries without
 * a string key, duplicate keys).
 */
final class DcaFieldKeyOrderFixer extends AbstractFixer implements ConfigurableFixerInterface
{
    /**
     * Placeholder for all keys that are not listed.
     */
    public const OTHER_KEYS = '*';

    public const DEFAULT_FIELD_ORDER = [
        'label',
        'exclude',
        'search',
        'sorting',
        'filter',
        'flag',
        'length',
        'inputType',
        'options',
        'options_callback',
        'foreignKey',
        'reference',
        'explanation',
        'default',
        'eval',
        'load_callback',
        'save_callback',
        'input_field_callback',
        'wizard',
        'xlabel',
        self::OTHER_KEYS,
        'relation',
        'sql',
    ];

    /**
     * Matches absolute and relative paths (ECS passes the paths as given on the command line).
     */
    public const DEFAULT_PATH_PATTERN = '#(^|/)contao/dca/[^/]+\.php$#';

    public const DEFAULT_EVAL_ORDER = [
        self::OTHER_KEYS,
    ];

    private const OPENING_BRACES = ['(', '[', '{', '${', '#['];

    private const CLOSING_BRACES = [')', ']', '}'];

    /**
     * @var array{field_order: list<string>, eval_order: list<string>, sort_eval: bool, path_pattern: string}|null
     */
    private array|null $config = null;

    public function getName(): string
    {
        return 'Markocupic/dca_field_key_order';
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'The keys of a field definition in a Contao DCA file must be in a defined order.',
            [
                new CodeSample(
                    <<<'PHP'
                        <?php

                        $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [
                            'sql'       => "varchar(255) NOT NULL default ''",
                            'eval'      => ['tl_class' => 'w50', 'mandatory' => true],
                            'inputType' => 'text',
                            'label'     => &$GLOBALS['TL_LANG']['tl_example']['title'],
                        ];

                        PHP,
                ),
            ],
        );
    }

    /**
     * Must run before the fixers that format arrays (indentation, trailing commas, alignment).
     */
    public function getPriority(): int
    {
        return 40;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(T_VARIABLE);
    }

    public function supports(\SplFileInfo $file): bool
    {
        $path = str_replace('\\', '/', $file->getPathname());

        return 1 === preg_match($this->getConfig()['path_pattern'], $path);
    }

    /**
     * @param array<string, mixed> $configuration
     */
    public function configure(array $configuration): void
    {
        $this->config = $this->getConfigurationDefinition()->resolve($configuration);
    }

    public function getConfigurationDefinition(): FixerConfigurationResolverInterface
    {
        return new FixerConfigurationResolver([
            (new FixerOptionBuilder('field_order', 'The order of the keys of a field. "*" stands for all keys that are not listed (they keep their order).'))
                ->setAllowedTypes(['array'])
                ->setDefault(self::DEFAULT_FIELD_ORDER)
                ->getOption(),
            (new FixerOptionBuilder('sort_eval', 'Whether to sort the keys of the "eval" array of a field, too.'))
                ->setAllowedTypes(['bool'])
                ->setDefault(true)
                ->getOption(),
            (new FixerOptionBuilder('eval_order', 'The order of the keys of the "eval" array. "*" stands for all keys that are not listed (they are sorted alphabetically).'))
                ->setAllowedTypes(['array'])
                ->setDefault(self::DEFAULT_EVAL_ORDER)
                ->getOption(),
            (new FixerOptionBuilder('path_pattern', 'Regular expression for the files to fix (the path is matched with forward slashes).'))
                ->setAllowedTypes(['string'])
                ->setDefault(self::DEFAULT_PATH_PATTERN)
                ->getOption(),
        ]);
    }

    protected function applyFix(\SplFileInfo $file, Tokens $tokens): void
    {
        $config = $this->getConfig();

        // Process the arrays from the bottom to the top, so the indexes of the arrays above stay valid
        $fieldArrays = $this->findFieldArrays($tokens);
        rsort($fieldArrays);

        foreach ($fieldArrays as $open) {
            if ($config['sort_eval']) {
                foreach ($this->findEvalArrays($tokens, $open) as $evalOpen) {
                    $this->sortArray($tokens, $evalOpen, $config['eval_order'], true);
                }
            }

            $this->sortArray($tokens, $open, $config['field_order'], false);
        }

        // $GLOBALS['TL_DCA']['tl_example']['fields']['title']['eval'] = [...]
        if ($config['sort_eval']) {
            $evalArrays = $this->findAssignedArrays($tokens, 4, 'fields');
            rsort($evalArrays);

            foreach ($evalArrays as $open) {
                $this->sortArray($tokens, $open, $config['eval_order'], true);
            }
        }
    }

    /**
     * @return array{field_order: list<string>, eval_order: list<string>, sort_eval: bool, path_pattern: string}
     */
    private function getConfig(): array
    {
        if (null === $this->config) {
            $this->configure([]);
        }

        return $this->config;
    }

    /**
     * Returns the index of the opening brace of every field definition.
     *
     * @return list<int>
     */
    private function findFieldArrays(Tokens $tokens): array
    {
        // $GLOBALS['TL_DCA']['tl_example']['fields']['title'] = [...]
        $result = $this->findAssignedArrays($tokens, 3, 'fields');

        // $GLOBALS['TL_DCA']['tl_example']['fields'] = ['title' => [...]]
        foreach ($this->findAssignedArrays($tokens, 2, 'fields') as $open) {
            $result = [...$result, ...$this->findValueArrays($tokens, $open)];
        }

        // $GLOBALS['TL_DCA']['tl_example'] = ['fields' => ['title' => [...]]]
        foreach ($this->findAssignedArrays($tokens, 1, null) as $open) {
            foreach ($this->findValueArrays($tokens, $open, 'fields') as $fieldsOpen) {
                $result = [...$result, ...$this->findValueArrays($tokens, $fieldsOpen)];
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * Finds the arrays assigned to $GLOBALS['TL_DCA'][…] with the given number of
     * keys after 'TL_DCA'. The second key (after the table) must be $secondKey.
     *
     * @return list<int>
     */
    private function findAssignedArrays(Tokens $tokens, int $depth, string|null $secondKey): array
    {
        $result = [];

        foreach ($tokens as $index => $token) {
            if (!$token->isGivenKind(T_VARIABLE) || '$GLOBALS' !== $token->getContent()) {
                continue;
            }

            $keys = [];
            $pos = $index;

            while (true) {
                $next = $tokens->getNextMeaningfulToken($pos);

                if (null === $next || '[' !== $tokens[$next]->getContent()) {
                    break;
                }

                $close = $this->findClosingBrace($tokens, $next);

                if (null === $close) {
                    continue 2;
                }

                $keys[] = $this->getStringKey($tokens, $next + 1, $close - 1);
                $pos = $close;
            }

            if (\count($keys) !== $depth + 1 || 'TL_DCA' !== $keys[0]) {
                continue;
            }

            if (null !== $secondKey && $secondKey !== ($keys[2] ?? null)) {
                continue;
            }

            if ($depth >= 4 && 'eval' !== $keys[4]) {
                continue;
            }

            $assignment = $tokens->getNextMeaningfulToken($pos);

            if (null === $assignment || '=' !== $tokens[$assignment]->getContent()) {
                continue;
            }

            $open = $this->getArrayOpen($tokens, $tokens->getNextMeaningfulToken($assignment));

            if (null !== $open) {
                $result[] = $open;
            }
        }

        return $result;
    }

    /**
     * Returns the opening braces of the arrays that are values of the given array.
     *
     * @param string|null $key Only the value of this key (null = the values of all keys)
     *
     * @return list<int>
     */
    private function findValueArrays(Tokens $tokens, int $open, string|null $key = null): array
    {
        $elements = $this->getElements($tokens, $open);

        if (null === $elements) {
            return [];
        }

        $result = [];

        foreach ($elements as $element) {
            if (null === $element['arrow'] || (null !== $key && $key !== $element['key'])) {
                continue;
            }

            $valueOpen = $this->getArrayOpen($tokens, $tokens->getNextMeaningfulToken($element['arrow']));

            // The array must be the whole value, e.g. not "[...] + $defaults"
            if (null !== $valueOpen && $this->findClosingBrace($tokens, $valueOpen) === $element['end']) {
                $result[] = $valueOpen;
            }
        }

        return $result;
    }

    /**
     * @return list<int>
     */
    private function findEvalArrays(Tokens $tokens, int $fieldOpen): array
    {
        return $this->findValueArrays($tokens, $fieldOpen, 'eval');
    }

    /**
     * Returns the index of the opening brace, if an array starts at the given index: [ or array(.
     */
    private function getArrayOpen(Tokens $tokens, int|null $index): int|null
    {
        if (null === $index) {
            return null;
        }

        if ($tokens[$index]->isGivenKind(T_ARRAY)) {
            $index = $tokens->getNextMeaningfulToken($index);

            return null !== $index && '(' === $tokens[$index]->getContent() ? $index : null;
        }

        // A "[" at the beginning of an expression is always an array
        return '[' === $tokens[$index]->getContent() ? $index : null;
    }

    private function findClosingBrace(Tokens $tokens, int $open): int|null
    {
        $depth = 0;

        for ($i = $open, $count = \count($tokens); $i < $count; ++$i) {
            $token = $tokens[$i];

            // Braces inside of strings and comments do not count
            if ($token->isGivenKind([T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML, T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING])) {
                continue;
            }

            $content = $token->getContent();

            if (\in_array($content, self::OPENING_BRACES, true)) {
                ++$depth;
            } elseif (\in_array($content, self::CLOSING_BRACES, true) && 0 === --$depth) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Returns the value of the string, if the tokens in the range are a single string literal.
     */
    private function getStringKey(Tokens $tokens, int $start, int $end): string|null
    {
        $string = null;

        for ($i = $start; $i <= $end; ++$i) {
            $token = $tokens[$i];

            if ($token->isWhitespace() || $token->isComment()) {
                continue;
            }

            if (null !== $string || !$token->isGivenKind(T_CONSTANT_ENCAPSED_STRING)) {
                return null;
            }

            $string = $token->getContent();
        }

        if (null === $string) {
            return null;
        }

        $quote = $string[0];
        $value = substr($string, 1, -1);

        // Keys with escape sequences are not supported
        if (str_contains($value, '\\') || ('"' !== $quote && "'" !== $quote)) {
            return null;
        }

        return $value;
    }

    /**
     * Splits the array into its entries.
     *
     * @return list<array{start: int, end: int, comma: int|null, key: string|null, arrow: int|null}>|null Null, if the array cannot be parsed
     */
    private function getElements(Tokens $tokens, int $open): array|null
    {
        $close = $this->findClosingBrace($tokens, $open);

        if (null === $close) {
            return null;
        }

        $elements = [];
        $start = null;
        $end = null;
        $arrow = null;

        $add = static function (int|null $comma) use (&$elements, &$start, &$end, &$arrow): void {
            if (null !== $start) {
                $elements[] = ['start' => $start, 'end' => $end, 'comma' => $comma, 'key' => null, 'arrow' => $arrow];
            }

            $start = $end = $arrow = null;
        };

        for ($i = $open + 1; $i < $close; ++$i) {
            $token = $tokens[$i];

            if ($token->isWhitespace() || $token->isComment()) {
                continue;
            }

            $content = $token->getContent();

            if (',' === $content) {
                // Two commas in a row: not a regular array
                if (null === $start) {
                    return null;
                }

                $add($i);

                continue;
            }

            $start ??= $i;

            if (null === $arrow && $token->isGivenKind(T_DOUBLE_ARROW)) {
                $arrow = $i;
            }

            // Skip nested braces (arrays, closures, function calls)
            if (\in_array($content, self::OPENING_BRACES, true) && !$token->isGivenKind([T_ENCAPSED_AND_WHITESPACE, T_CONSTANT_ENCAPSED_STRING])) {
                $i = $this->findClosingBrace($tokens, $i);

                if (null === $i) {
                    return null;
                }
            }

            $end = $i;
        }

        $add(null);

        foreach ($elements as $k => $element) {
            if (null !== $element['arrow']) {
                $elements[$k]['key'] = $this->getStringKey($tokens, $element['start'], $element['arrow'] - 1);
            }
        }

        return $elements;
    }

    /**
     * @param list<string> $order
     */
    private function sortArray(Tokens $tokens, int $open, array $order, bool $sortOthersAlphabetically): void
    {
        $close = $this->findClosingBrace($tokens, $open);
        $elements = $this->getElements($tokens, $open);

        if (null === $close || null === $elements || \count($elements) < 2) {
            return;
        }

        $keys = array_column($elements, 'key');

        // Entries without a string key (spread operator, list entries, constants) or duplicate keys
        if (\in_array(null, $keys, true) || \count(array_unique($keys)) !== \count($keys)) {
            return;
        }

        $sortedKeys = $this->sortKeys($keys, $order, $sortOthersAlphabetically);

        if ($sortedKeys === $keys) {
            return;
        }

        $count = \count($elements);
        $hasTrailingComma = null !== $elements[$count - 1]['comma'];

        // Split the content of the array into one chunk per entry:
        // [whitespace and comments above] [entry] [comma] [comment at the end of the line]
        $chunks = [];
        $pos = $open + 1;

        foreach ($elements as $k => $element) {
            $leading = $this->slice($tokens, $pos, $element['start'] - 1);
            $code = $this->slice($tokens, $element['start'], $element['end']);

            // A comment between the entry and its comma belongs to the entry
            if (null !== $element['comma']) {
                $code = [...$code, ...$this->trimWhitespace($this->slice($tokens, $element['end'] + 1, $element['comma'] - 1))];
            }

            $pos = ($element['comma'] ?? $element['end']) + 1;
            $limit = ($elements[$k + 1]['start'] ?? $close) - 1;
            $trailing = [];

            // Comments on the same line as the entry
            for ($i = $pos; $i <= $limit; ++$i) {
                $token = $tokens[$i];

                if ($token->isComment()) {
                    $trailing = $this->slice($tokens, $pos, $i);

                    continue;
                }

                if (!$token->isWhitespace() || str_contains($token->getContent(), "\n")) {
                    break;
                }
            }

            $pos += \count($trailing);

            // Without a comma, a block comment behind the entry stays in front of the new comma.
            // A line comment must follow the comma, otherwise it would comment it out.
            if (null === $element['comma'] && [] !== $trailing && str_starts_with($trailing[array_key_last($trailing)]->getContent(), '/*')) {
                $code = [...$code, ...$trailing];
                $trailing = [];
            }

            $chunks[$element['key']] = [
                'leading' => $leading,
                'hasLeadingComment' => $this->containsComment($leading),
                'code' => $code,
                'trailing' => $trailing,
            ];
        }

        // Whitespace (and comments) between the last entry and the closing brace
        $tail = $this->slice($tokens, $pos, $close - 1);

        $new = [];

        foreach ($sortedKeys as $position => $key) {
            $chunk = $chunks[$key];

            // The whitespace stays where it is (e.g. empty lines). Comments above an entry move with the entry.
            $leading = $chunk['hasLeadingComment'] ? $chunk['leading'] : $chunks[$keys[$position]]['leading'];

            if ($chunks[$keys[$position]]['hasLeadingComment'] && !$chunk['hasLeadingComment']) {
                $leading = $this->getWhitespaceAfterLastComment($chunks[$keys[$position]]['leading']);
            }

            $new = [...$new, ...$leading, ...$chunk['code']];

            if ($position < $count - 1 || $hasTrailingComma) {
                $new[] = new Token(',');
            }

            $new = [...$new, ...$chunk['trailing']];
        }

        $new = [...$new, ...$tail];

        $tokens->overrideRange($open + 1, $close - 1, $new);
    }

    /**
     * @param list<string> $keys
     * @param list<string> $order
     *
     * @return list<string>
     */
    private function sortKeys(array $keys, array $order, bool $sortOthersAlphabetically): array
    {
        $ranks = array_flip(array_values($order));
        $otherRank = $ranks[self::OTHER_KEYS] ?? \count($order);

        $sorted = $keys;
        $positions = array_flip($keys);

        usort(
            $sorted,
            static function (string $a, string $b) use ($ranks, $otherRank, $positions, $sortOthersAlphabetically): int {
                $rankA = self::OTHER_KEYS !== $a && isset($ranks[$a]) ? $ranks[$a] : $otherRank;
                $rankB = self::OTHER_KEYS !== $b && isset($ranks[$b]) ? $ranks[$b] : $otherRank;

                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }

                if ($sortOthersAlphabetically) {
                    return strcasecmp($a, $b) ?: strcmp($a, $b);
                }

                return $positions[$a] <=> $positions[$b];
            },
        );

        return $sorted;
    }

    /**
     * @return list<Token>
     */
    private function slice(Tokens $tokens, int $start, int $end): array
    {
        $result = [];

        for ($i = $start; $i <= $end; ++$i) {
            $result[] = clone $tokens[$i];
        }

        return $result;
    }

    /**
     * @param list<Token> $tokens
     *
     * @return list<Token>
     */
    private function trimWhitespace(array $tokens): array
    {
        while ([] !== $tokens && $tokens[array_key_last($tokens)]->isWhitespace()) {
            array_pop($tokens);
        }

        // Keep one space in front of the comment
        if ([] !== $tokens && $tokens[0]->isWhitespace()) {
            $tokens[0] = new Token([T_WHITESPACE, ' ']);
        }

        return array_values($tokens);
    }

    /**
     * @param list<Token> $tokens
     */
    private function containsComment(array $tokens): bool
    {
        foreach ($tokens as $token) {
            if ($token->isComment()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<Token> $tokens
     *
     * @return list<Token>
     */
    private function getWhitespaceAfterLastComment(array $tokens): array
    {
        $result = [];

        foreach (array_reverse($tokens) as $token) {
            if ($token->isComment()) {
                break;
            }

            array_unshift($result, $token);
        }

        return $result;
    }
}
