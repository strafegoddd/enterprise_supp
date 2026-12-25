<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Throwable;

final class FormulaExpressionEngine
{
    private const AGGREGATES = ['AVG', 'SUM', 'MIN', 'MAX', 'COUNT'];
    private const AGGREGATE_PATTERN = '/\b(AVG|SUM|MIN|MAX|COUNT)\s*\(\s*([A-Za-z_][A-Za-z0-9_]*)\s*\)/';

    private ExpressionLanguage $language;

    public function __construct()
    {
        $this->language = new ExpressionLanguage();
        $this->registerAggregates();
    }

    public function isCollectionExpression(string $expression): bool
    {
        return preg_match('/\b(?:AVG|SUM|MIN|MAX|COUNT)\s*\(/', $expression) === 1;
    }

    public function validate(string $expression, array $allowedVariables, bool $collection): void
    {
        $expression = trim($expression);

        if ($expression === '' || !preg_match('/\A[A-Za-z0-9_\s.+\-*\/%(),]+\z/D', $expression)) {
            throw new \InvalidArgumentException('Используйте числа, коды показателей, скобки и арифметические операторы.');
        }

        if (preg_match('/\b[A-Za-z_][A-Za-z0-9_]*\s*\./', $expression)) {
            throw new \InvalidArgumentException('Доступ к свойствам не поддерживается.');
        }

        if ($collection) {
            preg_match_all(self::AGGREGATE_PATTERN, $expression, $aggregateMatches);
            $functionCalls = preg_match_all('/\b[A-Za-z_][A-Za-z0-9_]*\s*\(/', $expression);

            if ($aggregateMatches[0] === [] || $functionCalls !== count($aggregateMatches[0])) {
                throw new \InvalidArgumentException('В групповом режиме разрешены только AVG(), SUM(), MIN(), MAX() и COUNT() с одним показателем.');
            }

            $expressionWithoutAggregates = preg_replace(self::AGGREGATE_PATTERN, '1', $expression);
            if (preg_match('/[A-Za-z_][A-Za-z0-9_]*/', (string) $expressionWithoutAggregates)) {
                throw new \InvalidArgumentException('В групповом выражении каждый показатель должен использоваться внутри агрегатной функции.');
            }

            $usedVariables = array_values(array_unique($aggregateMatches[2]));
        } else {
            if ($this->isCollectionExpression($expression)
                || preg_match('/\b[A-Za-z_][A-Za-z0-9_]*\s*\(/', $expression)) {
                throw new \InvalidArgumentException('Агрегатные функции доступны только для групповых вычислений.');
            }

            preg_match_all('/[A-Za-z_][A-Za-z0-9_]*/', $expression, $matches);
            $usedVariables = array_values(array_unique($matches[0]));
        }

        $expectedVariables = array_values(array_unique($allowedVariables));
        sort($usedVariables);
        sort($expectedVariables);

        if ($usedVariables !== $expectedVariables) {
            throw new \InvalidArgumentException('Коды переменных в выражении должны точно соответствовать выбранным показателям.');
        }

        try {
            $this->language->lint($expression, $expectedVariables);
        } catch (Throwable $exception) {
            throw new \InvalidArgumentException('Некорректное выражение: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public function evaluate(string $expression, array $context): mixed
    {
        return $this->language->evaluate($expression, $context);
    }

    private function registerAggregates(): void
    {
        $this->language->register(
            'AVG',
            static fn (string $values): string => sprintf('(array_sum((array) %1$s) / count((array) %1$s))', $values),
            static function (array $arguments, mixed $values): float {
                $items = self::numericValues($values);
                return array_sum($items) / count($items);
            },
        );

        $this->language->register(
            'SUM',
            static fn (string $values): string => sprintf('array_sum((array) %s)', $values),
            static function (array $arguments, mixed $values): float {
                return array_sum(self::numericValues($values));
            },
        );

        $this->language->register(
            'MIN',
            static fn (string $values): string => sprintf('min((array) %s)', $values),
            static function (array $arguments, mixed $values): float {
                return min(self::numericValues($values));
            },
        );

        $this->language->register(
            'MAX',
            static fn (string $values): string => sprintf('max((array) %s)', $values),
            static function (array $arguments, mixed $values): float {
                return max(self::numericValues($values));
            },
        );

        $this->language->register(
            'COUNT',
            static fn (string $values): string => sprintf('count((array) %s)', $values),
            static function (array $arguments, mixed $values): int {
                return count(self::numericValues($values));
            },
        );
    }

    private static function numericValues(mixed $values): array
    {
        if (!is_array($values) || $values === []) {
            throw new \InvalidArgumentException('Для агрегатной функции необходим непустой список значений.');
        }

        foreach ($values as $value) {
            if (!is_int($value) && !is_float($value) && !is_numeric($value)) {
                throw new \UnexpectedValueException('Агрегатная функция получила нечисловое значение.');
            }
        }

        return array_map('floatval', $values);
    }
}
