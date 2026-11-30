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

namespace Tests\Madcoders\SyliusRmaPlugin\Unit\Services\Reason;

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReason;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadline;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Madcoders\SyliusRmaPlugin\Services\Reason\SeasonalReturnDeadlineResolver;
use Prophecy\PhpUnit\ProphecyTrait;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Tests\Madcoders\SyliusRmaPlugin\Unit\UnitTestCase;

class SeasonalReturnDeadlineResolverTest extends UnitTestCase
{
    use ProphecyTrait;

    private const SHIPPED_AT = '2026-12-10 15:00:00';

    /**
     * @test
     *
     * @dataProvider placementDates
     */
    function it_applies_a_rule_only_to_orders_placed_inside_its_inclusive_window(string $placedAt, bool $covered)
    {
        $reason = $this->reason('damaged');
        $rule = $this->untilDateRule('christmas', '2026-11-15', '2026-12-24', '2027-01-31', ['WEB'], [$reason]);

        $match = $this->resolver([$rule])->resolve($this->order('WEB', $placedAt), $reason, new \DateTimeImmutable(self::SHIPPED_AT));

        $this->assertSame($covered, null !== $match);
    }

    public static function placementDates(): iterable
    {
        yield 'the day before the window' => ['2026-11-14 23:59:59', false];
        yield 'the first day of the window' => ['2026-11-15 00:00:00', true];
        yield 'inside the window' => ['2026-12-01 12:00:00', true];
        yield 'the last day of the window, late evening' => ['2026-12-24 23:59:59', true];
        yield 'the day after the window' => ['2026-12-25 00:00:00', false];
    }

    /** @test */
    function it_ignores_a_rule_for_another_channel()
    {
        $reason = $this->reason('damaged');
        $rule = $this->untilDateRule('christmas', '2026-11-15', '2026-12-24', '2027-01-31', ['OTHER'], [$reason]);

        $this->assertNull($this->resolver([$rule])->resolve($this->order('WEB', '2026-12-01'), $reason, new \DateTimeImmutable(self::SHIPPED_AT)));
    }

    /** @test */
    function it_ignores_a_rule_that_does_not_list_the_reason()
    {
        $damaged = $this->reason('damaged');
        $rule = $this->untilDateRule('christmas', '2026-11-15', '2026-12-24', '2027-01-31', ['WEB'], [$damaged]);

        $this->assertNull($this->resolver([$rule])->resolve($this->order('WEB', '2026-12-01'), $this->reason('wrong_size'), new \DateTimeImmutable(self::SHIPPED_AT)));
    }

    /** @test */
    function it_ignores_an_order_without_a_checkout_date()
    {
        $reason = $this->reason('damaged');
        $rule = $this->untilDateRule('christmas', '2026-11-15', '2026-12-24', '2027-01-31', ['WEB'], [$reason]);

        $this->assertNull($this->resolver([$rule])->resolve($this->order('WEB', null), $reason, new \DateTimeImmutable(self::SHIPPED_AT)));
    }

    /** @test */
    function it_ends_an_until_date_rule_at_the_midnight_after_that_date()
    {
        $reason = $this->reason('damaged');
        $rule = $this->untilDateRule('christmas', '2026-11-15', '2026-12-24', '2027-01-31', ['WEB'], [$reason]);

        $match = $this->resolver([$rule])->resolve($this->order('WEB', '2026-12-01'), $reason, new \DateTimeImmutable(self::SHIPPED_AT));

        $this->assertNotNull($match);
        $this->assertSame($rule, $match->rule);
        $this->assertSame('2027-01-31', $match->getLastReturnDay()->format('Y-m-d'));
        $this->assertTrue($match->isOpenAt(new \DateTimeImmutable('2027-01-31 23:59:59')));
        $this->assertFalse($match->isOpenAt(new \DateTimeImmutable('2027-02-01 00:00:00')));
        $this->assertTrue($match->isOpenAt(new \DateTimeImmutable('2027-02-05 23:59:59'), 5));
        $this->assertFalse($match->isOpenAt(new \DateTimeImmutable('2027-02-06 00:00:00'), 5));
        $this->assertSame('2027-02-05', $match->getLastReturnDay(5)->format('Y-m-d'));
    }

    /** @test */
    function it_counts_a_days_rule_in_total_days_since_the_shipment_like_the_base_deadline()
    {
        $reason = $this->reason('damaged');
        $rule = $this->daysRule('christmas', '2026-11-15', '2026-12-24', 60, ['WEB'], [$reason]);
        $shippedAt = new \DateTimeImmutable(self::SHIPPED_AT);

        $match = $this->resolver([$rule])->resolve($this->order('WEB', '2026-12-01'), $reason, $shippedAt);

        $this->assertNotNull($match);
        // Day 60 since the shipment is still open, day 61 is not: the same boundary as
        // ElapsedDaysReturnDeadlineChecker (elapsed days <= deadline).
        $day60 = $shippedAt->modify('+60 days 23 hours');
        $day61 = $shippedAt->modify('+61 days');
        $this->assertSame(60, $shippedAt->diff($day60)->days);
        $this->assertSame(61, $shippedAt->diff($day61)->days);
        $this->assertTrue($match->isOpenAt($day60));
        $this->assertFalse($match->isOpenAt($day61));
        $this->assertSame('2027-02-08', $match->getLastReturnDay()->format('Y-m-d'));
    }

    /** @test */
    function it_picks_the_most_generous_rule_when_several_cover_the_order()
    {
        $reason = $this->reason('damaged');
        $short = $this->untilDateRule('short', '2026-11-01', '2026-12-31', '2027-01-10', ['WEB'], [$reason]);
        $long = $this->daysRule('long', '2026-11-01', '2026-12-31', 90, ['WEB'], [$reason]);
        $medium = $this->untilDateRule('medium', '2026-11-01', '2026-12-31', '2027-01-31', ['WEB'], [$reason]);

        $match = $this->resolver([$short, $long, $medium])->resolve($this->order('WEB', '2026-12-01'), $reason, new \DateTimeImmutable(self::SHIPPED_AT));

        $this->assertNotNull($match);
        $this->assertSame($long, $match->rule);
        $this->assertSame('2027-03-10', $match->getLastReturnDay()->format('Y-m-d'));
    }

    /** @test */
    function it_loads_the_enabled_rules_once_per_request_and_again_after_a_reset()
    {
        $reason = $this->reason('damaged');
        $rule = $this->daysRule('christmas', '2026-11-15', '2026-12-24', 60, ['WEB'], [$reason]);

        $repository = $this->prophesize(RepositoryInterface::class);
        $repository->findBy(['enabled' => true])->willReturn([$rule])->shouldBeCalledTimes(2);
        $resolver = new SeasonalReturnDeadlineResolver($repository->reveal());

        $order = $this->order('WEB', '2026-12-01');
        $shippedAt = new \DateTimeImmutable(self::SHIPPED_AT);
        $resolver->resolve($order, $reason, $shippedAt);
        $resolver->resolve($order, $this->reason('wrong_size'), $shippedAt);
        $resolver->reset();
        $resolver->resolve($order, $reason, $shippedAt);
    }

    /**
     * @param list<SeasonalReturnDeadlineInterface> $rules
     */
    private function resolver(array $rules): SeasonalReturnDeadlineResolver
    {
        $repository = $this->prophesize(RepositoryInterface::class);
        $repository->findBy(['enabled' => true])->willReturn($rules);

        return new SeasonalReturnDeadlineResolver($repository->reveal());
    }

    private function order(string $channelCode, ?string $placedAt): OrderInterface
    {
        $channel = new Channel();
        $channel->setCode($channelCode);

        $order = new Order();
        $order->setChannel($channel);
        $order->setCheckoutCompletedAt(null === $placedAt ? null : new \DateTime($placedAt));

        return $order;
    }

    private function reason(string $code): OrderReturnReasonInterface
    {
        $reason = new OrderReturnReason();
        $reason->setCode($code);

        return $reason;
    }

    /**
     * @param list<string> $channelCodes
     * @param list<OrderReturnReasonInterface> $reasons
     */
    private function untilDateRule(string $code, string $from, string $to, string $until, array $channelCodes, array $reasons): SeasonalReturnDeadlineInterface
    {
        $rule = $this->rule($code, $from, $to, $channelCodes, $reasons);
        $rule->setType(SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE);
        $rule->setUntilDate(new \DateTime($until));

        return $rule;
    }

    /**
     * @param list<string> $channelCodes
     * @param list<OrderReturnReasonInterface> $reasons
     */
    private function daysRule(string $code, string $from, string $to, int $days, array $channelCodes, array $reasons): SeasonalReturnDeadlineInterface
    {
        $rule = $this->rule($code, $from, $to, $channelCodes, $reasons);
        $rule->setType(SeasonalReturnDeadlineInterface::TYPE_DAYS);
        $rule->setDays($days);

        return $rule;
    }

    /**
     * @param list<string> $channelCodes
     * @param list<OrderReturnReasonInterface> $reasons
     */
    private function rule(string $code, string $from, string $to, array $channelCodes, array $reasons): SeasonalReturnDeadlineInterface
    {
        $rule = new SeasonalReturnDeadline();
        $rule->setCode($code);
        $rule->setName(ucfirst($code));
        $rule->setPlacedFrom(new \DateTime($from));
        $rule->setPlacedTo(new \DateTime($to));
        foreach ($channelCodes as $channelCode) {
            $channel = new Channel();
            $channel->setCode($channelCode);
            $rule->addChannel($channel);
        }
        foreach ($reasons as $reason) {
            $rule->addReason($reason);
        }

        return $rule;
    }
}
