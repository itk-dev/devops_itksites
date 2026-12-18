<?php

declare(strict_types=1);

namespace App\Form\Type\Admin;

use App\Doctrine\Functions\SemverNumeric;
use Composer\Semver\VersionParser;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\FilterTrait;
use Symfony\Contracts\Translation\TranslatableInterface;

class SemverFilter implements FilterInterface
{
    use FilterTrait;

    public static function new(string $propertyName, false|string|TranslatableInterface|null $label = null): self
    {
        return new self()
            ->setFilterFqcn(self::class)
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(SemverFilterType::class);
    }

    public function apply(QueryBuilder $queryBuilder, FilterDataDto $filterDataDto, ?FieldDto $fieldDto, EntityDto $entityDto): void
    {
        // EasyAdmin's FilterDataDto splits the compound form: getValue() returns
        // the "value" field as a scalar, getComparison() returns the operator,
        // and getValue2() returns the optional second value (used for between).
        $value = trim((string) $filterDataDto->getValue());
        $value2 = trim((string) $filterDataDto->getValue2());
        $comparison = $filterDataDto->getComparison();

        if ('' === $value || !in_array($comparison, SemverFilterType::COMPARISON_CHOICES, true)) {
            return;
        }

        // When the user fills the upper-bound field together with a directional
        // operator (>, >=, <, <=), treat the filter as a range. The operator's
        // inclusivity carries over (>= / <= → inclusive, > / < → exclusive),
        // so the natural reading "from X to Y" works regardless of which side
        // the user picked. Range operators (between / between_exclusive)
        // require both values and behave the same way. = and != are exact
        // matches, so value2 is ignored.
        $isExplicitRange = in_array($comparison, [SemverFilterType::COMPARISON_BETWEEN, SemverFilterType::COMPARISON_BETWEEN_EXCLUSIVE], true);
        $autoRange = '' !== $value2 && in_array($comparison, [
            SemverFilterType::COMPARISON_GT,
            SemverFilterType::COMPARISON_GTE,
            SemverFilterType::COMPARISON_LT,
            SemverFilterType::COMPARISON_LTE,
        ], true);
        $isRange = $isExplicitRange || $autoRange;

        if ($isExplicitRange && '' === $value2) {
            return;
        }

        try {
            $parser = new VersionParser();
            $parser->normalize($value);
            if ($isRange) {
                $parser->normalize($value2);
            }
        } catch (\UnexpectedValueException) {
            $queryBuilder->andWhere('1 = 0');

            return;
        }

        $alias = $filterDataDto->getEntityAlias();
        $property = $filterDataDto->getProperty();
        $parameter = $filterDataDto->getParameterName();

        // The SEMVER_NUMERIC DQL function returns NULL for non-semver inputs,
        // and a NULL comparison is always falsy in SQL, so non-semver rows
        // (e.g. "?", "unknown", "main") are excluded. The user input is bound
        // as BIGINT values from PHP: passing the string through SEMVER_NUMERIC
        // again would emit the placeholder five times.
        //
        // A version is a prefix: "8.4" is all of 8.4.*, so "= 8.4" finds
        // 8.4.28, "<= 8.4" includes it and "> 8.4" starts at 8.5.
        $field = sprintf('SEMVER_NUMERIC(%s.%s)', $alias, $property);

        if ($isRange) {
            $inclusive = in_array($comparison, [
                SemverFilterType::COMPARISON_BETWEEN,
                SemverFilterType::COMPARISON_GTE,
                SemverFilterType::COMPARISON_LTE,
            ], true);

            // Sort the two values so the user can enter them in any order:
            // "< 11.3.0" with value2 = "10.0.0" still gives a sane range.
            $values = [$value, $value2];
            usort($values, static fn (string $a, string $b): int => SemverNumeric::toNumeric($a) <=> SemverNumeric::toNumeric($b));
            $low = SemverNumeric::range($values[0]);
            $high = SemverNumeric::range($values[1]);

            $queryBuilder
                ->andWhere(sprintf('%1$s %2$s :%3$s_min AND %1$s %4$s :%3$s_max', $field, $inclusive ? '>=' : '>', $parameter, $inclusive ? '<=' : '<'))
                ->setParameter($parameter.'_min', $inclusive ? $low[0] : $low[1])
                ->setParameter($parameter.'_max', $inclusive ? $high[1] : $high[0])
            ;

            return;
        }

        [$min, $max] = SemverNumeric::range($value);

        if (in_array($comparison, [SemverFilterType::COMPARISON_EQ, SemverFilterType::COMPARISON_NEQ], true)) {
            $queryBuilder
                ->andWhere(sprintf('%1$s %2$sBETWEEN :%3$s_min AND :%3$s_max', $field, SemverFilterType::COMPARISON_NEQ === $comparison ? 'NOT ' : '', $parameter))
                ->setParameter($parameter.'_min', $min)
                ->setParameter($parameter.'_max', $max)
            ;

            return;
        }

        $queryBuilder
            ->andWhere(sprintf('%s %s :%s', $field, $comparison, $parameter))
            ->setParameter($parameter, in_array($comparison, [SemverFilterType::COMPARISON_GT, SemverFilterType::COMPARISON_LTE], true) ? $max : $min)
        ;
    }
}
