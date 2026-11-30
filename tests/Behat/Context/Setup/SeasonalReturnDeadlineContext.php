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

namespace Tests\Madcoders\SyliusRmaPlugin\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Doctrine\Persistence\ObjectManager;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Sylius\Behat\Service\SharedStorageInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Webmozart\Assert\Assert;

/**
 * Creates seasonal return deadline rules (#99) directly in the database for the current channel,
 * with placement windows and deadlines relative to today, so scenarios do not age.
 */
class SeasonalReturnDeadlineContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private RepositoryInterface $returnReasonRepository,
        private FactoryInterface $ruleFactory,
        private RepositoryInterface $ruleRepository,
        private ObjectManager $orderManager,
    ) {
    }

    /**
     * @Given /^(the order) was placed (\d+) days ago$/
     */
    public function theOrderWasPlacedDaysAgo(OrderInterface $order, int $days): void
    {
        $order->setCheckoutCompletedAt(new \DateTime(sprintf('-%d days', $days)));
        $this->orderManager->flush();
    }

    /**
     * @Given /^there is a seasonal return deadline "([^"]+)" for orders placed between (\d+) and (\d+) days ago giving the return reason "([^"]+)" (\d+) days$/
     */
    public function thereIsADaysRule(string $name, int $fromDaysAgo, int $toDaysAgo, string $reasonCode, int $days): void
    {
        $rule = $this->createRule($name, $fromDaysAgo, $toDaysAgo, $reasonCode);
        $rule->setType(SeasonalReturnDeadlineInterface::TYPE_DAYS);
        $rule->setDays($days);

        $this->ruleRepository->add($rule);
    }

    /**
     * @Given /^there is a seasonal return deadline "([^"]+)" for orders placed between (\d+) and (\d+) days ago giving the return reason "([^"]+)" until (\d+) days from now$/
     */
    public function thereIsAnUntilDateRuleInTheFuture(string $name, int $fromDaysAgo, int $toDaysAgo, string $reasonCode, int $daysFromNow): void
    {
        $this->addUntilDateRule($name, $fromDaysAgo, $toDaysAgo, $reasonCode, new \DateTime(sprintf('+%d days', $daysFromNow)));
    }

    /**
     * @Given /^there is a seasonal return deadline "([^"]+)" for orders placed between (\d+) and (\d+) days ago giving the return reason "([^"]+)" until (\d+) days ago$/
     */
    public function thereIsAnUntilDateRuleInThePast(string $name, int $fromDaysAgo, int $toDaysAgo, string $reasonCode, int $daysAgo): void
    {
        $this->addUntilDateRule($name, $fromDaysAgo, $toDaysAgo, $reasonCode, new \DateTime(sprintf('-%d days', $daysAgo)));
    }

    /**
     * @Given /^the seasonal return deadline "([^"]+)" has been disabled$/
     */
    public function theSeasonalReturnDeadlineHasBeenDisabled(string $name): void
    {
        $rule = $this->ruleRepository->findOneBy(['code' => $this->codeOf($name)]);
        Assert::isInstanceOf($rule, SeasonalReturnDeadlineInterface::class);

        $rule->setEnabled(false);
        $this->ruleRepository->add($rule);
    }

    private function addUntilDateRule(string $name, int $fromDaysAgo, int $toDaysAgo, string $reasonCode, \DateTime $untilDate): void
    {
        $rule = $this->createRule($name, $fromDaysAgo, $toDaysAgo, $reasonCode);
        $rule->setType(SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE);
        $rule->setUntilDate($untilDate);

        $this->ruleRepository->add($rule);
    }

    private function createRule(string $name, int $fromDaysAgo, int $toDaysAgo, string $reasonCode): SeasonalReturnDeadlineInterface
    {
        $reason = $this->returnReasonRepository->findOneBy(['code' => $reasonCode]);
        Assert::isInstanceOf($reason, OrderReturnReasonInterface::class);

        $channel = $this->sharedStorage->get('channel');
        Assert::isInstanceOf($channel, ChannelInterface::class);

        /** @var SeasonalReturnDeadlineInterface $rule */
        $rule = $this->ruleFactory->createNew();
        $rule->setCode($this->codeOf($name));
        $rule->setName($name);
        $rule->setPlacedFrom(new \DateTime(sprintf('-%d days', $fromDaysAgo)));
        $rule->setPlacedTo(new \DateTime(sprintf('-%d days', $toDaysAgo)));
        $rule->addChannel($channel);
        $rule->addReason($reason);

        return $rule;
    }

    private function codeOf(string $name): string
    {
        return strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '_', $name));
    }
}
