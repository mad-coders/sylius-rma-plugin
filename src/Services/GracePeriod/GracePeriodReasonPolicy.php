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

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;

/**
 * Which reasons a grace period can be granted on, and how the admin picks one (#92).
 *
 * A grace period extends a reason's deadline, so it only means something for an enabled reason
 * that has one: ElapsedDaysReturnDeadlineChecker never offers a reason without a deadline,
 * whatever the extra days.
 */
final class GracePeriodReasonPolicy
{
    public static function isGrantable(OrderReturnReasonInterface $reason): bool
    {
        return $reason->isEnabled() && null !== $reason->getDeadlineToReturn() && null !== $reason->getCode();
    }

    /**
     * Choice list for the grant form, label => reason code. The label is the reason name; when
     * two reasons share a name, the code is appended so both stay selectable (choice labels are
     * array keys, so equal names would otherwise collapse into one entry).
     *
     * @param iterable<OrderReturnReasonInterface> $reasons
     *
     * @return array<string, string>
     */
    public static function choices(iterable $reasons): array
    {
        $grantable = [];
        $nameCounts = [];
        foreach ($reasons as $reason) {
            if (!self::isGrantable($reason)) {
                continue;
            }

            $code = (string) $reason->getCode();
            $name = $reason->getName() ?? $code;
            $grantable[$code] = $name;
            $nameCounts[$name] = ($nameCounts[$name] ?? 0) + 1;
        }

        $choices = [];
        foreach ($grantable as $code => $name) {
            $label = $nameCounts[$name] > 1 ? sprintf('%s (%s)', $name, $code) : $name;
            $choices[$label] = $code;
        }

        return $choices;
    }
}
