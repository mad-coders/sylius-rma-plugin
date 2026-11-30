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

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Sylius\Component\Core\Model\OrderInterface;

interface SeasonalReturnDeadlineResolverInterface
{
    /**
     * The most generous enabled seasonal rule that covers this order (channel and placement date)
     * and reason, or null when none does. Per-order grace days are not included.
     */
    public function resolve(
        OrderInterface $order,
        OrderReturnReasonInterface $reason,
        \DateTimeInterface $shippedAt,
    ): ?SeasonalDeadlineMatch;
}
