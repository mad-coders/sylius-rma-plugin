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

namespace Tests\Madcoders\SyliusRmaPlugin\Unit\Services\Configuration;

use Madcoders\SyliusRmaPlugin\Entity\RmaConfiguration;
use Madcoders\SyliusRmaPlugin\Services\Configuration\ReturnAddressConfigurator;
use Prophecy\PhpUnit\ProphecyTrait;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Tests\Madcoders\SyliusRmaPlugin\Unit\UnitTestCase;

final class ReturnAddressConfiguratorTest extends UnitTestCase
{
    use ProphecyTrait;

    /** @test */
    public function it_finds_no_address_when_the_channel_has_none(): void
    {
        $channel = $this->prophesize(ChannelInterface::class)->reveal();
        $repository = $this->prophesize(RepositoryInterface::class);
        $repository->findOneBy(['channel' => $channel, 'parameter' => 'address'])->willReturn(null);

        $configurator = new ReturnAddressConfigurator($repository->reveal());

        self::assertNull($configurator->findReturnAddressForReturnForm($channel));
    }

    /** @test */
    public function it_still_throws_from_the_strict_getter_when_the_channel_has_no_address(): void
    {
        $channel = $this->prophesize(ChannelInterface::class)->reveal();
        $repository = $this->prophesize(RepositoryInterface::class);
        $repository->findOneBy(['channel' => $channel, 'parameter' => 'address'])->willReturn(null);

        $configurator = new ReturnAddressConfigurator($repository->reveal());

        $this->expectExceptionMessage('Address not defined for Selected channel');
        $configurator->getReturnAddressForReturnForm($channel);
    }

    /** @test */
    public function it_builds_the_address_from_the_channel_configuration(): void
    {
        $channel = $this->prophesize(ChannelInterface::class)->reveal();
        $configuration = new RmaConfiguration();
        $configuration->setParameter('address');
        $configuration->setValue((string) json_encode([
            'company' => 'Returns Warehouse Ltd',
            'countryCode' => 'US',
            'street' => '326 Avenue',
            'city' => 'New York',
            'postcode' => '73110',
        ]));

        $repository = $this->prophesize(RepositoryInterface::class);
        $repository->findOneBy(['channel' => $channel, 'parameter' => 'address'])->willReturn($configuration);

        $address = (new ReturnAddressConfigurator($repository->reveal()))->findReturnAddressForReturnForm($channel);

        self::assertNotNull($address);
        self::assertSame('Returns Warehouse Ltd', $address->getCompany());
        self::assertSame('US', $address->getCountryCode());
    }
}
