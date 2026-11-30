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
 *
 * @implements ExampleFactoryInterface<SeasonalReturnDeadlineInterface>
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
        Assert::minCount($options['channels'], 1, sprintf('Rule "%s": at least one channel is required.', $options['code']));
        Assert::minCount($options['reasons'], 1, sprintf('Rule "%s": at least one reason is required.', $options['code']));

        // Same rules as the admin form (SeasonalReturnDeadlineType::validateRule): an invalid rule
        // would load fine but never apply.
        $placedFrom = new \DateTime($options['placed_from']);
        $placedTo = new \DateTime($options['placed_to']);
        Assert::false($placedTo->format('Y-m-d') < $placedFrom->format('Y-m-d'), sprintf('Rule "%s": placed_to is before placed_from.', $options['code']));
        if (SeasonalReturnDeadlineInterface::TYPE_DAYS === $options['type']) {
            Assert::notNull($options['days'], sprintf('Rule "%s": a "days" rule needs days.', $options['code']));
            Assert::range($options['days'], SeasonalReturnDeadlineInterface::MIN_DAYS, SeasonalReturnDeadlineInterface::MAX_DAYS);
        } else {
            Assert::notNull($options['until_date'], sprintf('Rule "%s": an "until_date" rule needs until_date.', $options['code']));
            Assert::false((new \DateTime($options['until_date']))->format('Y-m-d') < $placedTo->format('Y-m-d'), sprintf('Rule "%s": until_date is before placed_to.', $options['code']));
        }

        $rule = $this->ruleFactory->createNew();
        $rule->setCode($options['code']);
        $rule->setName($options['name']);
        $rule->setEnabled($options['enabled']);
        $rule->setPlacedFrom($placedFrom);
        $rule->setPlacedTo($placedTo);
        $rule->setType($options['type']);
        // Like the admin form, keep only the value that matches the type.
        $isDays = SeasonalReturnDeadlineInterface::TYPE_DAYS === $options['type'];
        $rule->setDays($isDays ? $options['days'] : null);
        $rule->setUntilDate($isDays || null === $options['until_date'] ? null : new \DateTime($options['until_date']));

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
