<?php

declare(strict_types=1);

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

namespace Madcoders\SyliusRmaPlugin\Ui\Menu;

use Sylius\Bundle\UiBundle\Menu\Event\MenuBuilderEvent;

class AdminMenuListener
{
    public function addAdminMenuItems(MenuBuilderEvent $event): void
    {
        $menu = $event->getMenu();

        $newRmaSubmenu = $menu
            ->addChild('return-manager')
            ->setLabel('Return Manager')
            ->setLabelAttribute('icon', 'tabler:package')
            ->setExtra('always_open', true)
        ;

        $newRmaSubmenu
            ->addChild('return-manager-list', ['route' => 'madcoders_rma_admin_order_return_index'])
            ->setLabel('Returns')
            ->setLabelAttribute('icon', 'tabler:truck-return')
        ;

        $newRmaSubmenu
            ->addChild('return-reasons', ['route' => 'madcoders_rma_admin_order_return_reason_index'])
            ->setLabel('Return Reasons')
            ->setLabelAttribute('icon', 'tabler:edit')
        ;

        $newRmaSubmenu
            ->addChild('return-seasonal-deadlines', ['route' => 'madcoders_rma_admin_seasonal_return_deadline_index'])
            ->setLabel('madcoders_rma.admin.seasonal_deadline.menu')
            ->setLabelAttribute('icon', 'calendar alternate outline')
        ;

        $newRmaSubmenu
            ->addChild('return-consents', ['route' => 'madcoders_rma_admin_order_return_consent_index'])
            ->setLabel('Return Consents')
            ->setLabelAttribute('icon', 'tabler:briefcase')
        ;

        $newRmaSubmenu
            ->addChild('return-config', ['route' => 'madcoders_rma_admin_order_return_config_edit'])
            ->setLabel('Return Configuration')
            ->setLabelAttribute('icon', 'tabler:adjustments')
        ;
    }
}
