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

use Doctrine\Common\Collections\ArrayCollection;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadline;
use Madcoders\SyliusRmaPlugin\Services\Clock\ClockInterface;
use Madcoders\SyliusRmaPlugin\Services\Reason\GraceAwareReturnDeadlineCheckerInterface;
use Madcoders\SyliusRmaPlugin\Services\Reason\ReturnDeadlineCheckerInterface;
use Madcoders\SyliusRmaPlugin\Services\Reason\ReturnReasonEligibilityChecker;
use Madcoders\SyliusRmaPlugin\Services\Reason\ReturnReasonGracePeriodResolverInterface;
use Madcoders\SyliusRmaPlugin\Services\Reason\SeasonalDeadlineMatch;
use Madcoders\SyliusRmaPlugin\Services\Reason\SeasonalReturnDeadlineResolverInterface;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Tests\Madcoders\SyliusRmaPlugin\Unit\UnitTestCase;

class ReturnReasonEligibilityCheckerTest extends UnitTestCase
{
    use ProphecyTrait;

    /** @test */
    function it_rejects_a_reason_when_the_order_has_no_shipment()
    {
        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline(Argument::cetera())->shouldNotBeCalled();

        $order = $this->prophesize(OrderInterface::class);
        $order->getShipments()->willReturn(new ArrayCollection([]));

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal());

        $this->assertFalse($checker->isEligible($order->reveal(), $this->reason()));
    }

    /** @test */
    function it_rejects_a_reason_when_the_shipment_has_no_shipped_date()
    {
        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline(Argument::cetera())->shouldNotBeCalled();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn(null);

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal());

        $this->assertFalse($checker->isEligible($this->orderWith($shipment)->reveal(), $this->reason()));
    }

    /** @test */
    function it_delegates_to_the_deadline_checker_with_the_shipped_date()
    {
        $shippedAt = new \DateTimeImmutable('-5 days');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(true)->shouldBeCalledOnce();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal());

        $this->assertTrue($checker->isEligible($this->orderWith($shipment)->reveal(), $reason));
    }

    /** @test */
    function it_rejects_a_reason_when_the_deadline_checker_rejects_it()
    {
        $shippedAt = new \DateTimeImmutable('-40 days');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(false)->shouldBeCalledOnce();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal());

        $this->assertFalse($checker->isEligible($this->orderWith($shipment)->reveal(), $reason));
    }

    /** @test */
    function it_uses_the_base_deadline_when_the_order_has_no_grace_period()
    {
        $shippedAt = new \DateTimeImmutable('-5 days');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(GraceAwareReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(true)->shouldBeCalledOnce();
        $deadlineChecker->isWithinDeadlineWithGrace(Argument::cetera())->shouldNotBeCalled();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), $this->resolverReturning($order, $reason, 0));

        $this->assertTrue($checker->isEligible($order, $reason));
    }

    /** @test */
    function it_extends_the_deadline_by_the_grace_period_granted_for_the_order()
    {
        $shippedAt = new \DateTimeImmutable('-30 days');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(GraceAwareReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadlineWithGrace($reason, $shippedAt, 20)->willReturn(true)->shouldBeCalledOnce();
        $deadlineChecker->isWithinDeadline(Argument::cetera())->shouldNotBeCalled();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), $this->resolverReturning($order, $reason, 20));

        $this->assertTrue($checker->isEligible($order, $reason));
    }

    /** @test */
    function it_keeps_the_base_deadline_for_a_deadline_checker_that_is_not_grace_aware()
    {
        $shippedAt = new \DateTimeImmutable('-30 days');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(false)->shouldBeCalledOnce();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), $this->resolverReturning($order, $reason, 20));

        $this->assertFalse($checker->isEligible($order, $reason));
    }

    /** @test */
    function it_does_not_let_a_grace_period_make_an_unshipped_order_eligible()
    {
        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn(null);

        $deadlineChecker = $this->prophesize(GraceAwareReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline(Argument::cetera())->shouldNotBeCalled();
        $deadlineChecker->isWithinDeadlineWithGrace(Argument::cetera())->shouldNotBeCalled();

        $resolver = $this->prophesize(ReturnReasonGracePeriodResolverInterface::class);
        $resolver->getExtraDays(Argument::cetera())->shouldNotBeCalled();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), $resolver->reveal());

        $this->assertFalse($checker->isEligible($this->orderWith($shipment)->reveal(), $this->reason()));
    }

    /** @test */
    function it_does_not_consult_seasonal_rules_when_the_base_deadline_is_still_open()
    {
        $shippedAt = new \DateTimeImmutable('-5 days');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(true);

        $seasonal = $this->prophesize(SeasonalReturnDeadlineResolverInterface::class);
        $seasonal->resolve(Argument::cetera())->shouldNotBeCalled();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), null, $seasonal->reveal(), $this->clockAt('2027-01-15'));

        $this->assertTrue($checker->isEligible($order, $reason));
    }

    /**
     * @test
     *
     * @dataProvider seasonalCases
     */
    function it_keeps_a_reason_available_until_the_seasonal_deadline_after_the_base_one_expired(string $now, int $graceDays, bool $eligible)
    {
        $shippedAt = new \DateTimeImmutable('2026-12-10 15:00:00');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(GraceAwareReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline(Argument::cetera())->willReturn(false);
        $deadlineChecker->isWithinDeadlineWithGrace(Argument::cetera())->willReturn(false);

        $checker = new ReturnReasonEligibilityChecker(
            $deadlineChecker->reveal(),
            $this->resolverReturning($order, $reason, $graceDays),
            $this->seasonalUntil($order, $reason, $shippedAt, '2027-01-31'),
            $this->clockAt($now),
        );

        $this->assertSame($eligible, $checker->isEligible($order, $reason));
    }

    public static function seasonalCases(): iterable
    {
        yield 'on the seasonal last day' => ['2027-01-31 23:59:59', 0, true];
        yield 'the day after the seasonal last day' => ['2027-02-01 00:00:00', 0, false];
        yield 'grace days extend the seasonal last day' => ['2027-02-05 12:00:00', 5, true];
        yield 'the day after the seasonal last day plus grace' => ['2027-02-06 00:00:00', 5, false];
    }

    /** @test */
    function it_applies_seasonal_rules_with_a_deadline_checker_that_is_not_grace_aware()
    {
        $shippedAt = new \DateTimeImmutable('2026-12-10 15:00:00');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(false);

        $checker = new ReturnReasonEligibilityChecker(
            $deadlineChecker->reveal(),
            $this->resolverReturning($order, $reason, 0),
            $this->seasonalUntil($order, $reason, $shippedAt, '2027-01-31'),
            $this->clockAt('2027-01-20'),
        );

        $this->assertTrue($checker->isEligible($order, $reason));
    }

    /** @test */
    function it_never_lets_a_seasonal_rule_offer_a_reason_without_a_deadline()
    {
        $shippedAt = new \DateTimeImmutable('2026-12-10 15:00:00');
        $reasonProphecy = $this->prophesize(OrderReturnReasonInterface::class);
        $reasonProphecy->getDeadlineToReturn()->willReturn(null);
        $reason = $reasonProphecy->reveal();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(false);

        $seasonal = $this->prophesize(SeasonalReturnDeadlineResolverInterface::class);
        $seasonal->resolve(Argument::cetera())->shouldNotBeCalled();

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), null, $seasonal->reveal(), $this->clockAt('2027-01-20'));

        $this->assertFalse($checker->isEligible($order, $reason));
    }

    /** @test */
    function it_rejects_a_reason_when_no_seasonal_rule_covers_the_order()
    {
        $shippedAt = new \DateTimeImmutable('2026-12-10 15:00:00');
        $reason = $this->reason();

        $shipment = $this->prophesize(ShipmentInterface::class);
        $shipment->getShippedAt()->willReturn($shippedAt);
        $order = $this->orderWith($shipment)->reveal();

        $deadlineChecker = $this->prophesize(ReturnDeadlineCheckerInterface::class);
        $deadlineChecker->isWithinDeadline($reason, $shippedAt)->willReturn(false);

        $seasonal = $this->prophesize(SeasonalReturnDeadlineResolverInterface::class);
        $seasonal->resolve($order, $reason, $shippedAt)->willReturn(null);

        $checker = new ReturnReasonEligibilityChecker($deadlineChecker->reveal(), null, $seasonal->reveal(), $this->clockAt('2027-01-20'));

        $this->assertFalse($checker->isEligible($order, $reason));
    }

    private function seasonalUntil(
        OrderInterface $order,
        OrderReturnReasonInterface $reason,
        \DateTimeImmutable $shippedAt,
        string $untilDate,
    ): SeasonalReturnDeadlineResolverInterface {
        $lastDay = new \DateTimeImmutable($untilDate . ' 00:00:00');
        $match = new SeasonalDeadlineMatch(new SeasonalReturnDeadline(), $lastDay, $lastDay->modify('+1 day'));

        $seasonal = $this->prophesize(SeasonalReturnDeadlineResolverInterface::class);
        $seasonal->resolve($order, $reason, $shippedAt)->willReturn($match);

        return $seasonal->reveal();
    }

    private function clockAt(string $now): ClockInterface
    {
        $clock = $this->prophesize(ClockInterface::class);
        $clock->now()->willReturn(new \DateTimeImmutable($now));

        return $clock->reveal();
    }

    private function reason(): OrderReturnReasonInterface
    {
        $reason = $this->prophesize(OrderReturnReasonInterface::class);
        $reason->getDeadlineToReturn()->willReturn(14);

        return $reason->reveal();
    }

    private function resolverReturning(
        OrderInterface $order,
        OrderReturnReasonInterface $reason,
        int $extraDays,
    ): ReturnReasonGracePeriodResolverInterface {
        $resolver = $this->prophesize(ReturnReasonGracePeriodResolverInterface::class);
        $resolver->getExtraDays($order, $reason)->willReturn($extraDays);

        return $resolver->reveal();
    }

    /**
     * @param ObjectProphecy<ShipmentInterface> $shipment
     *
     * @return ObjectProphecy<OrderInterface>
     */
    private function orderWith(ObjectProphecy $shipment): ObjectProphecy
    {
        $order = $this->prophesize(OrderInterface::class);
        $order->getShipments()->willReturn(new ArrayCollection([$shipment->reveal()]));

        return $order;
    }
}
