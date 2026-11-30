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

namespace Madcoders\SyliusRmaPlugin\Services\Reason;

use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Finds the most generous seasonal return deadline rule for an order and reason (#99, ADR 0017).
 *
 * The enabled rules are loaded once per request (there are only a handful) and filtered in memory,
 * so rendering an order list does not run one query per order and reason.
 */
final class SeasonalReturnDeadlineResolver implements SeasonalReturnDeadlineResolverInterface, ResetInterface
{
    /** @var list<SeasonalReturnDeadlineInterface>|null */
    private ?array $enabledRules = null;

    /**
     * @param RepositoryInterface<SeasonalReturnDeadlineInterface> $ruleRepository
     */
    public function __construct(private readonly RepositoryInterface $ruleRepository)
    {
    }

    public function resolve(
        OrderInterface $order,
        OrderReturnReasonInterface $reason,
        \DateTimeInterface $shippedAt,
    ): ?SeasonalDeadlineMatch {
        $placedAt = $order->getCheckoutCompletedAt();
        $channelCode = $order->getChannel()?->getCode();
        $reasonCode = $reason->getCode();
        if (null === $placedAt || null === $channelCode || null === $reasonCode || '' === $reasonCode) {
            return null;
        }

        $placedOn = $placedAt->format('Y-m-d');
        $best = null;
        foreach ($this->getEnabledRules() as $rule) {
            if (!$this->covers($rule, $placedOn, $channelCode, $reasonCode)) {
                continue;
            }

            $match = $this->createMatch($rule, $shippedAt);
            if (null !== $match && (null === $best || $match->endsBefore > $best->endsBefore)) {
                $best = $match;
            }
        }

        return $best;
    }

    public function reset(): void
    {
        $this->enabledRules = null;
    }

    /**
     * @return list<SeasonalReturnDeadlineInterface>
     */
    private function getEnabledRules(): array
    {
        return $this->enabledRules ??= $this->ruleRepository->findBy(['enabled' => true]);
    }

    private function covers(SeasonalReturnDeadlineInterface $rule, string $placedOn, string $channelCode, string $reasonCode): bool
    {
        $placedFrom = $rule->getPlacedFrom();
        $placedTo = $rule->getPlacedTo();
        if (null === $placedFrom || null === $placedTo) {
            return false;
        }

        // Day-level comparison on Y-m-d strings: both ends of the window are inclusive.
        if ($placedOn < $placedFrom->format('Y-m-d') || $placedOn > $placedTo->format('Y-m-d')) {
            return false;
        }

        $inChannel = false;
        foreach ($rule->getChannels() as $channel) {
            if ($channel->getCode() === $channelCode) {
                $inChannel = true;

                break;
            }
        }

        if (!$inChannel) {
            return false;
        }

        foreach ($rule->getReasons() as $ruleReason) {
            if ($ruleReason->getCode() === $reasonCode) {
                return true;
            }
        }

        return false;
    }

    private function createMatch(SeasonalReturnDeadlineInterface $rule, \DateTimeInterface $shippedAt): ?SeasonalDeadlineMatch
    {
        if (SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE === $rule->getType()) {
            $untilDate = $rule->getUntilDate();
            if (null === $untilDate) {
                return null;
            }

            $lastReturnDay = (new \DateTimeImmutable($untilDate->format('Y-m-d')))->setTime(0, 0);

            return new SeasonalDeadlineMatch($rule, $lastReturnDay, SeasonalDeadlineMatch::addDays($lastReturnDay, 1));
        }

        $days = $rule->getDays();
        if (null === $days || $days < 0) {
            return null;
        }

        // Never shift shippedAt to emulate an extension (DateInterval::$days is unsigned, #67);
        // the window is built forward from the real shipped date.
        $shipped = \DateTimeImmutable::createFromInterface($shippedAt);

        return new SeasonalDeadlineMatch(
            $rule,
            SeasonalDeadlineMatch::addDays($shipped, $days),
            SeasonalDeadlineMatch::addDays($shipped, $days + 1),
        );
    }
}
