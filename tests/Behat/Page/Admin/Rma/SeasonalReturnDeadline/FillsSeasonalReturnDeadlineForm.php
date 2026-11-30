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

use Behat\Mink\Element\NodeElement;
use Sylius\Behat\Behaviour\DocumentAccessor;

trait FillsSeasonalReturnDeadlineForm
{
    use DocumentAccessor;

    public function specifyCode(string $code): void
    {
        $this->getDocument()->fillField('madcoders_rma_seasonal_return_deadline_code', $code);
    }

    public function nameIt(string $name): void
    {
        $this->getDocument()->fillField('madcoders_rma_seasonal_return_deadline_name', $name);
    }

    public function setPlacementWindow(string $from, string $to): void
    {
        $this->getDocument()->fillField('madcoders_rma_seasonal_return_deadline_placedFrom', $from);
        $this->getDocument()->fillField('madcoders_rma_seasonal_return_deadline_placedTo', $to);
    }

    public function giveDays(string $days): void
    {
        $this->radio('days')->selectOption('days');
        $this->getDocument()->fillField('madcoders_rma_seasonal_return_deadline_days', $days);
    }

    public function giveUntilDate(string $date): void
    {
        $this->radio('until_date')->selectOption('until_date');
        $this->getDocument()->fillField('madcoders_rma_seasonal_return_deadline_untilDate', $date);
    }

    public function checkChannel(string $channelName): void
    {
        $this->checkboxIn('madcoders_rma_seasonal_return_deadline_channels', $channelName)->check();
    }

    public function checkReason(string $reasonName): void
    {
        $this->checkboxIn('madcoders_rma_seasonal_return_deadline_reasons', $reasonName)->check();
    }

    public function getDays(): string
    {
        return (string) $this->getDocument()->findField('madcoders_rma_seasonal_return_deadline_days')?->getValue();
    }

    public function isCodeFieldDisabled(): bool
    {
        return (bool) $this->getDocument()->findField('madcoders_rma_seasonal_return_deadline_code')?->hasAttribute('disabled');
    }

    public function hasValidationMessage(string $message): bool
    {
        return str_contains($this->getDocument()->getText(), $message);
    }

    private function radio(string $value): NodeElement
    {
        $radio = $this->getDocument()->find('css', sprintf('input[type="radio"][name="madcoders_rma_seasonal_return_deadline[type]"][value="%s"]', $value));
        if (null === $radio) {
            throw new \RuntimeException(sprintf('Deadline type radio "%s" not found.', $value));
        }

        return $radio;
    }

    private function checkboxIn(string $containerId, string $label): NodeElement
    {
        foreach ($this->getDocument()->findAll('css', sprintf('#%s input[type="checkbox"]', $containerId)) as $checkbox) {
            $labelElement = $this->getDocument()->find('css', sprintf('label[for="%s"]', (string) $checkbox->getAttribute('id')));
            if (null !== $labelElement && trim($labelElement->getText()) === $label) {
                return $checkbox;
            }
        }

        throw new \RuntimeException(sprintf('Checkbox "%s" not found in #%s.', $label, $containerId));
    }
}
