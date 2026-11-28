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

namespace Madcoders\SyliusRmaPlugin\Controller;

use Madcoders\SyliusRmaPlugin\Services\GracePeriod\GracePeriodPanelViewBuilder;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Repository\OrderRepositoryInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

/**
 * Renders the grace period panel of an order on its own (#67), for integrators who embed it with
 * render(controller()) outside the order page. The admin order page itself includes the panel
 * inline from a Twig hook (twig_hooks.yaml), through the madcoders_rma_grace_period_panel()
 * function, because a sub-request inside a hook breaks the twig-hooks profiler in debug mode.
 */
final readonly class AdminGracePeriodPanelController
{
    /**
     * @param OrderRepositoryInterface<OrderInterface> $orderRepository
     */
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private GracePeriodPanelViewBuilder $viewBuilder,
        private Environment $twig,
    ) {
    }

    public function __invoke(int $orderId): Response
    {
        $order = $this->orderRepository->find($orderId);
        if (!$order instanceof OrderInterface) {
            throw new NotFoundHttpException(sprintf('Order %d has not been found', $orderId));
        }

        return new Response($this->twig->render(
            '@MadcodersSyliusRmaPlugin/Admin/Order/GracePeriod/_panel.html.twig',
            $this->viewBuilder->build($order),
        ));
    }
}
