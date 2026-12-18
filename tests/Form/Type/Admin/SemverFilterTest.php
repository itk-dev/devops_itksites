<?php

declare(strict_types=1);

namespace App\Tests\Form\Type\Admin;

use App\Entity\Installation;
use App\Form\Type\Admin\SemverFilter;
use App\Form\Type\Admin\SemverFilterType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDto;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Regression test for SemverFilter::apply().
 *
 * The bug: apply() expected $filterDataDto->getValue() to return the full
 * compound-form array, but EasyAdmin's FilterDataDto already splits the
 * compound form's children into getValue() (the value scalar) and
 * getComparison() (the operator). With the bug, apply() returned early
 * because is_array($scalar) is false, so no SEMVER_NUMERIC constraint
 * was ever added to the query.
 */
class SemverFilterTest extends KernelTestCase
{
    #[DataProvider('semverFilterCases')]
    public function testApplyAddsSemverConstraint(string $comparison, string $userValue, int $expectedNumeric): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, $comparison, $userValue);

        $dql = $qb->getDQL();
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion)', $dql, 'SEMVER_NUMERIC clause must be added on the column');
        self::assertStringContainsString(' '.$comparison.' :frameworkVersion_0', $dql, 'Must use the requested operator and a single bound parameter');
        self::assertSame($expectedNumeric, $qb->getParameter('frameworkVersion_0')?->getValue(), 'User input must be pre-computed to a BIGINT and bound once');
    }

    public function testApplyReturnsEarlyWhenValueIsEmpty(): void
    {
        $qb = $this->makeInstallationQueryBuilder();
        $dqlBefore = $qb->getDQL();

        $this->apply($qb, '>', '');

        self::assertSame($dqlBefore, $qb->getDQL(), 'No constraint should be added when value is empty');
    }

    public function testApplyShortCircuitsToNoResultsOnInvalidInput(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, '>', 'not-a-version');

        self::assertStringContainsString('1 = 0', $qb->getDQL(), 'Invalid user input must produce a 0-row query');
    }

    public function testApplyHandlesExclusiveBetween(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, 'between_exclusive', '10', '11.3');

        $dql = $qb->getDQL();
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) > :frameworkVersion_0_min', $dql, 'Exclusive range must use > on the lower bound');
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) < :frameworkVersion_0_max', $dql, 'Exclusive range must use < on the upper bound');
        // "10" is all of 10.*, so the exclusive range starts after 10.9999.9999.
        self::assertSame(10_999_999_999_999, $qb->getParameter('frameworkVersion_0_min')?->getValue());
        self::assertSame(11_000_300_000_000, $qb->getParameter('frameworkVersion_0_max')?->getValue());
    }

    public function testApplyHandlesInclusiveBetween(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, 'between', '10', '11.3');

        $dql = $qb->getDQL();
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) >= :frameworkVersion_0_min', $dql, 'Inclusive range must use >= on the lower bound');
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) <= :frameworkVersion_0_max', $dql, 'Inclusive range must use <= on the upper bound');
    }

    public function testApplyReturnsEarlyForRangeWithoutUpperBound(): void
    {
        $qb = $this->makeInstallationQueryBuilder();
        $dqlBefore = $qb->getDQL();

        $this->apply($qb, 'between', '10', '');

        self::assertSame($dqlBefore, $qb->getDQL(), 'Missing upper bound on a range filter must be a no-op');
    }

    public function testApplyShortCircuitsRangeOnInvalidUpperBound(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, 'between_exclusive', '10', 'oops');

        self::assertStringContainsString('1 = 0', $qb->getDQL(), 'Invalid upper-bound input must produce a 0-row query');
    }

    /**
     * Regression: `>= 11.0.0` with value2=11.2.0 must produce a range,
     * not silently ignore the upper bound (which previously let 11.3.5
     * leak through).
     */
    public function testApplyAutoPromotesGteWithValue2ToInclusiveRange(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, '>=', '11.0.0', '11.2.0');

        $dql = $qb->getDQL();
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) >= :frameworkVersion_0_min', $dql);
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) <= :frameworkVersion_0_max', $dql);
        self::assertSame(11_000_000_000_000, $qb->getParameter('frameworkVersion_0_min')?->getValue());
        self::assertSame(11_000_200_009_999, $qb->getParameter('frameworkVersion_0_max')?->getValue());
    }

    public function testApplyAutoPromotesGtWithValue2ToExclusiveRange(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, '>', '11.0.0', '11.2.0');

        $dql = $qb->getDQL();
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) > :frameworkVersion_0_min', $dql);
        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) < :frameworkVersion_0_max', $dql);
    }

    /**
     * Auto-promote sorts the two values so users can enter them in either
     * order — "< 11.2.0" with value2 = "11.0.0" still means [11.0.0, 11.2.0].
     */
    public function testApplyAutoPromoteSortsValuesNumerically(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, '<', '11.2.0', '11.0.0');

        self::assertSame(11_000_000_009_999, $qb->getParameter('frameworkVersion_0_min')?->getValue());
        self::assertSame(11_000_200_000_000, $qb->getParameter('frameworkVersion_0_max')?->getValue());
    }

    public function testApplyIgnoresValue2ForEqualsOperator(): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, '=', '11.0.0', '11.2.0');

        self::assertSame(11_000_000_000_000, $qb->getParameter('frameworkVersion_0_min')?->getValue());
        self::assertSame(11_000_000_009_999, $qb->getParameter('frameworkVersion_0_max')?->getValue(), '= with value2 must match 11.0.0 only');
    }

    /**
     * A version is a prefix: "= 8.4" finds the sites on 8.4.28, and "!= 8.4" leaves them out.
     */
    #[DataProvider('prefixCases')]
    public function testApplyMatchesAVersionAsAPrefix(string $comparison, string $userValue, string $between, int $min, int $max): void
    {
        $qb = $this->makeInstallationQueryBuilder();

        $this->apply($qb, $comparison, $userValue);

        self::assertStringContainsString('SEMVER_NUMERIC(entity.frameworkVersion) '.$between.' :frameworkVersion_0_min AND :frameworkVersion_0_max', $qb->getDQL());
        self::assertSame($min, $qb->getParameter('frameworkVersion_0_min')?->getValue());
        self::assertSame($max, $qb->getParameter('frameworkVersion_0_max')?->getValue());
    }

    /**
     * @return iterable<string, array{string, string, string, int, int}>
     */
    public static function prefixCases(): iterable
    {
        yield 'minor equals' => ['=', '8.4', 'BETWEEN', 8_000_400_000_000, 8_000_499_999_999];
        yield 'patch equals' => ['=', '8.4.28', 'BETWEEN', 8_000_400_280_000, 8_000_400_289_999];
        yield 'minor not equals' => ['!=', '8.4', 'NOT BETWEEN', 8_000_400_000_000, 8_000_499_999_999];
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function semverFilterCases(): iterable
    {
        // <= and > compare with the end of the prefix, >= and < with its start.
        yield 'less-than-or-equal' => ['<=', '10.6.3', 10_000_600_039_999];
        yield 'less-than-or-equal minor' => ['<=', '8.3', 8_000_399_999_999];
        yield 'greater-than' => ['>', '10.0.0', 10_000_000_009_999];
        yield 'greater-than-or-equal' => ['>=', '8.4', 8_000_400_000_000];
        yield 'less-than' => ['<', '8.4', 8_000_400_000_000];
        yield 'v-prefix accepted' => ['<=', 'v5.5.40', 5_000_500_409_999];
    }

    private function apply(QueryBuilder $qb, string $comparison, string $userValue, string $userValue2 = ''): void
    {
        $filterDto = new FilterDto();
        $filterDto->setProperty('frameworkVersion');
        $filterDto->setFormType(SemverFilterType::class);

        SemverFilter::new('frameworkVersion')->apply(
            $qb,
            FilterDataDto::new(0, $filterDto, 'entity', [
                'comparison' => $comparison,
                'value' => $userValue,
                'value2' => $userValue2,
            ]),
            null,
            new EntityDto(Installation::class, $this->getEntityManager()->getClassMetadata(Installation::class)),
        );
    }

    private function makeInstallationQueryBuilder(): QueryBuilder
    {
        return $this->getEntityManager()->getRepository(Installation::class)->createQueryBuilder('entity');
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return static::getContainer()->get('doctrine')->getManager();
    }
}
