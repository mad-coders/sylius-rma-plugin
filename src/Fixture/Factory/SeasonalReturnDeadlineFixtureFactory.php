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

namespace Madcoders\SyliusRmaPlugin\Fixture\Factory;

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Sylius\Bundle\CoreBundle\Fixture\Factory\AbstractExampleFactory;
use Sylius\Bundle\CoreBundle\Fixture\Factory\ExampleFactoryInterface;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Webmozart\Assert\Assert;

/**
 * Creates seasonal return deadline rules (#99). Dates accept anything \DateTimeImmutable parses,
 * so a fixture can use either fixed dates ("2026-11-15") or relative ones ("-10 days").
 */
final class SeasonalReturnDeadlineFixtureFactory extends AbstractExampleFactory implements ExampleFactoryInterface
{
    private readonly OptionsResolver $optionsResolver;

    /**
     * @param FactoryInterface<SeasonalReturnDeadlineInterface> $ruleFactory
     * @param RepositoryInterface<ChannelInterface> $channelRepository
     * @param RepositoryInterface<OrderReturnReasonInterface> $reasonRepository
     */
    public function __construct(
        private readonly FactoryInterface $ruleFactory,
        private readonly RepositoryInterface $channelRepository,
        private readonly RepositoryInterface $reasonRepository,
    ) {
        $this->optionsResolver = new OptionsResolver();

        $this->configureOptions($this->optionsResolver);
    }

    /**
     * @inheritdoc
     */
    public function create(array $options = []): SeasonalReturnDeadlineInterface
    {
        $options = $this->optionsResolver->resolve($options);
        Assert::string($options['code']);
        Assert::string($options['name']);
        Assert::boolean($options['enabled']);
        Assert::string($options['placed_from']);
        Assert::string($options['placed_to']);
        Assert::string($options['type']);
        Assert::nullOrInteger($options['days']);
        Assert::nullOrString($options['until_date']);
        Assert::isArray($options['channels']);
        Assert::isArray($options['reasons']);

        $rule = $this->ruleFactory->createNew();
        $rule->setCode($options['code']);
        $rule->setName($options['name']);
        $rule->setEnabled($options['enabled']);
        $rule->setPlacedFrom(new \DateTime($options['placed_from']));
        $rule->setPlacedTo(new \DateTime($options['placed_to']));
        $rule->setType($options['type']);
        $rule->setDays($options['days']);
        $rule->setUntilDate(null === $options['until_date'] ? null : new \DateTime($options['until_date']));

        foreach ($options['channels'] as $channelCode) {
            Assert::string($channelCode);
            $channel = $this->channelRepository->findOneBy(['code' => $channelCode]);
            Assert::isInstanceOf($channel, ChannelInterface::class, sprintf('Channel "%s" does not exist.', $channelCode));
            $rule->addChannel($channel);
        }

        foreach ($options['reasons'] as $reasonCode) {
            Assert::string($reasonCode);
            $reason = $this->reasonRepository->findOneBy(['code' => $reasonCode]);
            Assert::isInstanceOf($reason, OrderReturnReasonInterface::class, sprintf('Return reason "%s" does not exist.', $reasonCode));
            $rule->addReason($reason);
        }

        return $rule;
    }

    protected function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setRequired('code')
            ->setAllowedTypes('code', 'string')
            ->setRequired('name')
            ->setAllowedTypes('name', 'string')
            ->setDefault('enabled', true)
            ->setAllowedTypes('enabled', 'bool')
            ->setRequired('placed_from')
            ->setAllowedTypes('placed_from', 'string')
            ->setRequired('placed_to')
            ->setAllowedTypes('placed_to', 'string')
            ->setDefault('type', SeasonalReturnDeadlineInterface::TYPE_DAYS)
            ->setAllowedValues('type', [SeasonalReturnDeadlineInterface::TYPE_DAYS, SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE])
            ->setDefault('days', null)
            ->setAllowedTypes('days', ['int', 'null'])
            ->setDefault('until_date', null)
            ->setAllowedTypes('until_date', ['string', 'null'])
            ->setDefault('channels', [])
            ->setAllowedTypes('channels', 'array')
            ->setDefault('reasons', [])
            ->setAllowedTypes('reasons', 'array')
        ;
    }
}
