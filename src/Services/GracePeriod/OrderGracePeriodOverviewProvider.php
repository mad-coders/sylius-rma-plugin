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

namespace Madcoders\SyliusRmaPlugin\Services\GracePeriod;

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonGracePeriodInterface;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonGracePeriodLogInterface;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

/**
 * Read model for the admin order grace period panel (#67): every enabled reason with its base
 * deadline, the grace period granted for the order and the resulting last return day, plus the
 * audit history newest first.
 */
final readonly class OrderGracePeriodOverviewProvider
{
    /**
     * @param RepositoryInterface<OrderReturnReasonInterface> $reasonRepository
     * @param RepositoryInterface<OrderReturnReasonGracePeriodInterface> $gracePeriodRepository
     * @param RepositoryInterface<OrderReturnReasonGracePeriodLogInterface> $gracePeriodLogRepository
     */
    public function __construct(
        private RepositoryInterface $reasonRepository,
        private RepositoryInterface $gracePeriodRepository,
        private RepositoryInterface $gracePeriodLogRepository,
    ) {
    }

    /**
     * @return list<GracePeriodOverviewRow>
     */
    public function getRows(OrderInterface $order): array
    {
        $gracePeriods = [];
        /** @var OrderReturnReasonGracePeriodInterface $gracePeriod */
        foreach ($this->gracePeriodRepository->findBy(['order' => $order]) as $gracePeriod) {
            $gracePeriods[(string) $gracePeriod->getReason()->getCode()] = $gracePeriod;
        }

        $shippedAt = $this->getShippedAt($order);
        $rows = [];
        /** @var OrderReturnReasonInterface $reason */
        foreach ($this->reasonRepository->findBy([], ['position' => 'ASC']) as $reason) {
            $gracePeriod = $gracePeriods[(string) $reason->getCode()] ?? null;
            $grantable = GracePeriodReasonPolicy::isGrantable($reason);

            // Grantable reasons are listed for granting; any other reason only while it has a
            // grace period for this order (e.g. the reason was disabled since), so it can still
            // be revoked (#92).
            if (!$grantable && null === $gracePeriod) {
                continue;
            }

            $deadline = $reason->getDeadlineToReturn();
            $rows[] = new GracePeriodOverviewRow(
                $reason,
                $deadline ?? 0,
                $gracePeriod,
                null === $deadline || null === $shippedAt
                    ? null
                    : self::lastReturnDay($shippedAt, $deadline + ($gracePeriod?->getExtraDays() ?? 0)),
                $grantable,
            );
        }

        return $rows;
    }

    /**
     * The last calendar day a return is still accepted, by the same rule as
     * ElapsedDaysReturnDeadlineChecker: allowed while the whole days elapsed since shipment do not
     * exceed the total, i.e. until one second before (total + 1) days after shipment (#92).
     */
    public static function lastReturnDay(\DateTimeImmutable $shippedAt, int $totalDays): \DateTimeImmutable
    {
        return $shippedAt
            ->add(new \DateInterval(sprintf('P%dD', $totalDays + 1)))
            ->sub(new \DateInterval('PT1S'))
        ;
    }

    /**
     * @return list<OrderReturnReasonGracePeriodLogInterface>
     */
    public function getHistory(OrderInterface $order): array
    {
        return $this->gracePeriodLogRepository->findBy(
            ['order' => $order],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
        );
    }

    /**
     * Same reference date the eligibility check uses: the first shipment's shipped date.
     */
    public function getShippedAt(OrderInterface $order): ?\DateTimeImmutable
    {
        $shipment = $order->getShipments()->first();
        if (!$shipment instanceof ShipmentInterface) {
            return null;
        }

        $shippedAt = $shipment->getShippedAt();

        return null === $shippedAt ? null : \DateTimeImmutable::createFromInterface($shippedAt);
    }
}
