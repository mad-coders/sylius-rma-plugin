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

namespace Madcoders\SyliusRmaPlugin\Fixture;

use Sylius\Bundle\CoreBundle\Fixture\AbstractResourceFixture;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;

final class SeasonalReturnDeadlineFixture extends AbstractResourceFixture
{
    public function getName(): string
    {
        return 'madcoders_rma_seasonal_return_deadline';
    }

    protected function configureResourceNode(ArrayNodeDefinition $resourceNode): void
    {
        $nodeBuilder = $resourceNode->children();
        $nodeBuilder->scalarNode('code')->cannotBeEmpty();
        $nodeBuilder->scalarNode('name')->cannotBeEmpty();
        $nodeBuilder->booleanNode('enabled');
        $nodeBuilder->scalarNode('placed_from')->cannotBeEmpty();
        $nodeBuilder->scalarNode('placed_to')->cannotBeEmpty();
        $nodeBuilder->scalarNode('type');
        $nodeBuilder->integerNode('days');
        $nodeBuilder->scalarNode('until_date');
        $nodeBuilder->arrayNode('channels')->scalarPrototype();
        $nodeBuilder->arrayNode('reasons')->scalarPrototype();
    }
}
