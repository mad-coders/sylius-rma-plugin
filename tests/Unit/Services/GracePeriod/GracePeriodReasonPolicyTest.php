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

namespace Tests\Madcoders\SyliusRmaPlugin\Unit\Services\GracePeriod;

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Services\GracePeriod\GracePeriodReasonPolicy;
use Prophecy\PhpUnit\ProphecyTrait;
use Tests\Madcoders\SyliusRmaPlugin\Unit\UnitTestCase;

final class GracePeriodReasonPolicyTest extends UnitTestCase
{
    use ProphecyTrait;

    /** @test */
    public function it_only_allows_grace_periods_on_enabled_reasons_with_a_deadline(): void
    {
        self::assertTrue(GracePeriodReasonPolicy::isGrantable($this->reason('damaged', 'Damaged', 14)));
        self::assertFalse(GracePeriodReasonPolicy::isGrantable($this->reason('disabled', 'Disabled', 14, false)));
        self::assertFalse(GracePeriodReasonPolicy::isGrantable($this->reason('goodwill', 'Goodwill', null)));
    }

    /** @test */
    public function it_offers_only_grantable_reasons_labelled_by_name(): void
    {
        $choices = GracePeriodReasonPolicy::choices([
            $this->reason('damaged', 'Damaged', 14),
            $this->reason('disabled', 'Disabled', 14, false),
            $this->reason('goodwill', 'Goodwill', null),
        ]);

        self::assertSame(['Damaged' => 'damaged'], $choices);
    }

    /** @test */
    public function it_keeps_reasons_with_the_same_name_apart_by_appending_the_code(): void
    {
        $choices = GracePeriodReasonPolicy::choices([
            $this->reason('damaged_eu', 'Damaged', 14),
            $this->reason('damaged_us', 'Damaged', 30),
            $this->reason('wrong_size', 'Wrong size', 30),
        ]);

        self::assertSame([
            'Damaged (damaged_eu)' => 'damaged_eu',
            'Damaged (damaged_us)' => 'damaged_us',
            'Wrong size' => 'wrong_size',
        ], $choices);
    }

    private function reason(string $code, string $name, ?int $deadline, bool $enabled = true): OrderReturnReasonInterface
    {
        $reason = $this->prophesize(OrderReturnReasonInterface::class);
        $reason->getCode()->willReturn($code);
        $reason->getName()->willReturn($name);
        $reason->getDeadlineToReturn()->willReturn($deadline);
        $reason->isEnabled()->willReturn($enabled);

        return $reason->reveal();
    }
}
