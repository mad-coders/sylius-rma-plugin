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

namespace Madcoders\SyliusRmaPlugin\Services\Reason;

use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;

/**
 * The seasonal rule that gives an order and reason the most generous window (#99).
 *
 * - lastReturnDay: the last day a return is accepted (shown to admins).
 * - endsBefore: the exclusive instant from which the reason is no longer available. For a "days"
 *   rule it is shippedAt + (N + 1) days, the same boundary as the base elapsed-days check; for an
 *   "until date" rule it is the midnight after that date.
 */
final readonly class SeasonalDeadlineMatch
{
    public function __construct(
        public SeasonalReturnDeadlineInterface $rule,
        public \DateTimeImmutable $lastReturnDay,
        public \DateTimeImmutable $endsBefore,
    ) {
    }

    /**
     * Whether the reason is still available at $now, with $graceDays per-order extra days on top.
     */
    public function isOpenAt(\DateTimeImmutable $now, int $graceDays = 0): bool
    {
        return $now < self::addDays($this->endsBefore, $graceDays);
    }

    public function getLastReturnDay(int $graceDays = 0): \DateTimeImmutable
    {
        return self::addDays($this->lastReturnDay, $graceDays);
    }

    public static function addDays(\DateTimeImmutable $date, int $days): \DateTimeImmutable
    {
        return 0 === $days ? $date : $date->add(new \DateInterval(sprintf('P%dD', $days)));
    }
}
