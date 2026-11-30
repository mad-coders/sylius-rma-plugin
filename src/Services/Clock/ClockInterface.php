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

namespace Madcoders\SyliusRmaPlugin\Services\Clock;

/**
 * The plugin's own clock, so date-boundary logic can be tested deterministically. symfony/clock is
 * not used because it needs Symfony 6.2+, which the Sylius 1.12 line does not guarantee.
 */
interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}
