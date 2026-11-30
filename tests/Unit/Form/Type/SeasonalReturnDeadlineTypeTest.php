<?php

/*
 * This file is part of package:
 * Sylius RMA Plugin
 *
 * @copyright MADCODERS Team (www.madcoders.co)
 * @licence For the full copyright and license information, please view the LICENSE
 *
 * Architects of this package:
 * @author Leonid Moshko <l.moshko@madcoders.pl>
 * @author Piotr Lewandowski <p.lewandowski@madcoders.pl>
 */

declare(strict_types=1);

namespace Tests\Madcoders\SyliusRmaPlugin\Unit\Form\Type;

use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadline;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Madcoders\SyliusRmaPlugin\Form\Type\SeasonalReturnDeadlineType;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;
use Tests\Madcoders\SyliusRmaPlugin\Unit\UnitTestCase;

class SeasonalReturnDeadlineTypeTest extends UnitTestCase
{
    /** @test */
    function it_accepts_a_valid_days_rule()
    {
        $this->assertSame([], $this->violations($this->daysRule(60)));
    }

    /** @test */
    function it_accepts_a_valid_until_date_rule_ending_on_the_last_placement_day()
    {
        $this->assertSame([], $this->violations($this->untilDateRule('2026-12-24')));
    }

    /**
     * @test
     *
     * @dataProvider invalidDays
     */
    function it_rejects_days_outside_one_to_three_hundred_sixty_five(?int $days)
    {
        $this->assertSame(
            ['days' => 'madcoders_rma.validator.seasonal_deadline.days.range'],
            $this->violations($this->daysRule($days)),
        );
    }

    public static function invalidDays(): iterable
    {
        yield 'missing' => [null];
        yield 'zero' => [0];
        yield 'above the maximum' => [366];
    }

    /** @test */
    function it_accepts_the_day_limits()
    {
        $this->assertSame([], $this->violations($this->daysRule(1)));
        $this->assertSame([], $this->violations($this->daysRule(365)));
    }

    /** @test */
    function it_rejects_a_window_that_ends_before_it_starts()
    {
        $rule = $this->daysRule(60);
        $rule->setPlacedTo(new \DateTime('2026-11-14'));

        $this->assertSame(
            ['placedTo' => 'madcoders_rma.validator.seasonal_deadline.placed_to.before_placed_from'],
            $this->violations($rule),
        );
    }

    /** @test */
    function it_rejects_an_until_date_rule_without_a_date()
    {
        $this->assertSame(
            ['untilDate' => 'madcoders_rma.validator.seasonal_deadline.until_date.not_blank'],
            $this->violations($this->untilDateRule(null)),
        );
    }

    /** @test */
    function it_rejects_an_until_date_before_the_last_placement_day()
    {
        $this->assertSame(
            ['untilDate' => 'madcoders_rma.validator.seasonal_deadline.until_date.before_placed_to'],
            $this->violations($this->untilDateRule('2026-12-23')),
        );
    }

    /** @test */
    function it_rejects_an_unknown_type()
    {
        $rule = $this->daysRule(60);
        $rule->setType('weeks');

        $this->assertSame(
            ['type' => 'madcoders_rma.validator.seasonal_deadline.type.invalid'],
            $this->violations($rule),
        );
    }

    /**
     * @return array<string, string> message template by property path
     */
    private function violations(SeasonalReturnDeadlineInterface $rule): array
    {
        $violations = Validation::createValidator()->validate(
            $rule,
            new Callback([SeasonalReturnDeadlineType::class, 'validateRule']),
        );

        $result = [];
        foreach ($violations as $violation) {
            $result[$violation->getPropertyPath()] = $violation->getMessageTemplate();
        }

        return $result;
    }

    private function daysRule(?int $days): SeasonalReturnDeadlineInterface
    {
        $rule = $this->rule();
        $rule->setType(SeasonalReturnDeadlineInterface::TYPE_DAYS);
        $rule->setDays($days);

        return $rule;
    }

    private function untilDateRule(?string $untilDate): SeasonalReturnDeadlineInterface
    {
        $rule = $this->rule();
        $rule->setType(SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE);
        $rule->setUntilDate(null === $untilDate ? null : new \DateTime($untilDate));

        return $rule;
    }

    private function rule(): SeasonalReturnDeadlineInterface
    {
        $rule = new SeasonalReturnDeadline();
        $rule->setCode('christmas');
        $rule->setName('Christmas');
        $rule->setPlacedFrom(new \DateTime('2026-11-15'));
        $rule->setPlacedTo(new \DateTime('2026-12-24'));

        return $rule;
    }
}
