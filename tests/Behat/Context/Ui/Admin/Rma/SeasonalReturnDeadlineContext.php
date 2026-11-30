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

namespace Tests\Madcoders\SyliusRmaPlugin\Behat\Context\Ui\Admin\Rma;

use Behat\Behat\Context\Context;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Sylius\Behat\Page\Admin\Crud\IndexPageInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Tests\Madcoders\SyliusRmaPlugin\Behat\Page\Admin\Rma\SeasonalReturnDeadline\CreatePage;
use Tests\Madcoders\SyliusRmaPlugin\Behat\Page\Admin\Rma\SeasonalReturnDeadline\FormPageInterface;
use Tests\Madcoders\SyliusRmaPlugin\Behat\Page\Admin\Rma\SeasonalReturnDeadline\UpdatePage;
use Webmozart\Assert\Assert;

class SeasonalReturnDeadlineContext implements Context
{
    private ?FormPageInterface $currentPage = null;

    public function __construct(
        private IndexPageInterface $indexPage,
        private CreatePage $createPage,
        private UpdatePage $updatePage,
        private RepositoryInterface $ruleRepository,
    ) {
    }

    /**
     * @When I browse seasonal return deadlines
     */
    public function iBrowseSeasonalReturnDeadlines(): void
    {
        $this->indexPage->open();
    }

    /**
     * @Given I want to create a new seasonal return deadline
     */
    public function iWantToCreateANewSeasonalReturnDeadline(): void
    {
        $this->createPage->open();
        $this->currentPage = $this->createPage;
    }

    /**
     * @Given I want to modify the seasonal return deadline :name
     */
    public function iWantToModifyTheSeasonalReturnDeadline(string $name): void
    {
        $this->updatePage->open(['id' => $this->ruleNamed($name)->getId()]);
        $this->currentPage = $this->updatePage;
    }

    /**
     * @When I specify its code as :code
     */
    public function iSpecifyItsCodeAs(string $code): void
    {
        $this->form()->specifyCode($code);
    }

    /**
     * @When I name it :name
     */
    public function iNameIt(string $name): void
    {
        $this->form()->nameIt($name);
    }

    /**
     * @When I make it apply to orders placed from :from to :to
     */
    public function iMakeItApplyToOrdersPlacedFromTo(string $from, string $to): void
    {
        $this->form()->setPlacementWindow($from, $to);
    }

    /**
     * @When /^I give it (-?\d+) days to return$/
     * @When I change its days to return to :days
     */
    public function iGiveItDaysToReturn(string $days): void
    {
        $this->form()->giveDays($days);
    }

    /**
     * @When I allow returns until :date
     */
    public function iAllowReturnsUntil(string $date): void
    {
        $this->form()->giveUntilDate($date);
    }

    /**
     * @When I make it available in channel :channelName
     */
    public function iMakeItAvailableInChannel(string $channelName): void
    {
        $this->form()->checkChannel($channelName);
    }

    /**
     * @When I make it apply to the return reason :reasonName
     */
    public function iMakeItApplyToTheReturnReason(string $reasonName): void
    {
        $this->form()->checkReason($reasonName);
    }

    /**
     * @When I add it
     * @When I try to add it
     */
    public function iAddIt(): void
    {
        $this->createPage->create();
    }

    /**
     * @When I save my changes
     */
    public function iSaveMyChanges(): void
    {
        $this->updatePage->saveChanges();
    }

    /**
     * @When I delete the seasonal return deadline :name
     */
    public function iDeleteTheSeasonalReturnDeadline(string $name): void
    {
        $this->indexPage->open();
        $this->indexPage->deleteResourceOnPage(['name' => $name]);
    }

    /**
     * @Then the seasonal return deadline :name should appear in the list
     */
    public function theSeasonalReturnDeadlineShouldAppearInTheList(string $name): void
    {
        $this->indexPage->open();
        Assert::true($this->indexPage->isSingleResourceOnPage(['name' => $name]));
    }

    /**
     * @Then the seasonal return deadline :name should no longer exist
     */
    public function theSeasonalReturnDeadlineShouldNoLongerExist(string $name): void
    {
        $this->indexPage->open();
        Assert::false($this->indexPage->isSingleResourceOnPage(['name' => $name]));
    }

    /**
     * @Then the seasonal return deadline :name should give :days days to return
     */
    public function theSeasonalReturnDeadlineShouldGiveDays(string $name, string $days): void
    {
        $this->updatePage->open(['id' => $this->ruleNamed($name)->getId()]);
        Assert::same($this->updatePage->getDays(), $days);
    }

    /**
     * @Then I should not be able to edit its code
     */
    public function iShouldNotBeAbleToEditItsCode(): void
    {
        Assert::true($this->updatePage->isCodeFieldDisabled());
    }

    /**
     * @Then I should see the seasonal return deadline validation message :message
     */
    public function iShouldSeeTheValidationMessage(string $message): void
    {
        Assert::true(
            $this->form()->hasValidationMessage($message),
            sprintf('Expected to see the validation message "%s", but it was not found on the page.', $message),
        );
    }

    /**
     * @Then there should be no seasonal return deadline with code :code
     */
    public function thereShouldBeNoSeasonalReturnDeadlineWithCode(string $code): void
    {
        Assert::null($this->ruleRepository->findOneBy(['code' => $code]));
    }

    private function form(): FormPageInterface
    {
        Assert::notNull($this->currentPage, 'Open the create or update page first.');

        return $this->currentPage;
    }

    private function ruleNamed(string $name): SeasonalReturnDeadlineInterface
    {
        $rule = $this->ruleRepository->findOneBy(['name' => $name]);
        Assert::isInstanceOf($rule, SeasonalReturnDeadlineInterface::class);

        return $rule;
    }
}
