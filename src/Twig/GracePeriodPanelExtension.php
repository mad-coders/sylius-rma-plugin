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

namespace Madcoders\SyliusRmaPlugin\Twig;

use Madcoders\SyliusRmaPlugin\Services\GracePeriod\GracePeriodPanelViewBuilder;
use Sylius\Component\Core\Model\OrderInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Lets the admin order page hook render the grace period panel inline. A render(controller())
 * sub-request inside a Twig hook breaks the twig-hooks profiler in debug mode ("Event ... is not
 * started"), so the hook includes the panel template with these variables instead.
 */
final readonly class GracePeriodPanelExtension
{
    public function __construct(private GracePeriodPanelViewBuilder $viewBuilder)
    {
    }

    /**
     * @return array<string, mixed>
     */
    #[AsTwigFunction(name: 'madcoders_rma_grace_period_panel')]
    public function panel(OrderInterface $order): array
    {
        return $this->viewBuilder->build($order);
    }
}
