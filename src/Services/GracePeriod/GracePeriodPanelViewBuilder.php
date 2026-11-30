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
use Madcoders\SyliusRmaPlugin\Form\Type\GracePeriodType;
use Sylius\Component\Core\Model\OrderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Builds the variables of the admin order "Return grace periods" panel
 * (`@MadcodersSyliusRmaPlugin/Admin/Order/GracePeriod/_panel.html.twig`). Shared by the Twig hook
 * (through the `madcoders_rma_grace_period_panel()` function) and AdminGracePeriodPanelController.
 */
final readonly class GracePeriodPanelViewBuilder
{
    public function __construct(
        private OrderGracePeriodOverviewProvider $overviewProvider,
        private FormFactoryInterface $formFactory,
        private RouterInterface $router,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(OrderInterface $order): array
    {
        $rows = $this->overviewProvider->getRows($order);

        $form = $this->formFactory->create(GracePeriodType::class, null, [
            'action' => $this->router->generate('madcoders_rma_admin_order_grace_period_grant', ['orderId' => $order->getId()]),
            'reasons' => GracePeriodReasonPolicy::choices(array_map(
                static fn (GracePeriodOverviewRow $row): OrderReturnReasonInterface => $row->reason,
                $rows,
            )),
        ]);

        return [
            'order' => $order,
            'rows' => $rows,
            'history' => $this->overviewProvider->getHistory($order),
            'shipped_at' => $this->overviewProvider->getShippedAt($order),
            'form' => $form->createView(),
        ];
    }
}
