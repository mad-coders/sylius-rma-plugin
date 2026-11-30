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

namespace Tests\Madcoders\SyliusRmaPlugin\Behat\Page\Admin\Rma\SeasonalReturnDeadline;

interface FormPageInterface
{
    public function specifyCode(string $code): void;

    public function nameIt(string $name): void;

    public function setPlacementWindow(string $from, string $to): void;

    public function giveDays(string $days): void;

    public function giveUntilDate(string $date): void;

    public function checkChannel(string $channelName): void;

    public function checkReason(string $reasonName): void;

    public function getDays(): string;

    public function isCodeFieldDisabled(): bool;

    public function hasValidationMessage(string $message): bool;
}
