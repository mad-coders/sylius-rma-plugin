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

namespace Tests\Madcoders\SyliusRmaPlugin\Unit\Controller;

use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Madcoders\SyliusRmaPlugin\Controller\AdminGracePeriodGrantController;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnChangeLogAuthor;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Services\GracePeriod\GracePeriodManagerInterface;
use Madcoders\SyliusRmaPlugin\Services\RmaAdminUserData;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Repository\OrderRepositoryInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tests\Madcoders\SyliusRmaPlugin\Unit\UnitTestCase;

final class AdminGracePeriodGrantControllerTest extends UnitTestCase
{
    use ProphecyTrait;

    /** @test */
    public function it_asks_to_retry_instead_of_failing_when_a_concurrent_grant_hits_the_unique_index(): void
    {
        $order = $this->prophesize(OrderInterface::class)->reveal();
        $orderRepository = $this->prophesize(OrderRepositoryInterface::class);
        $orderRepository->find(7)->willReturn($order);

        $reason = $this->prophesize(OrderReturnReasonInterface::class);
        $reason->getCode()->willReturn('damaged');
        $reason->getName()->willReturn('Damaged');
        $reason->getDeadlineToReturn()->willReturn(14);
        $reason->isEnabled()->willReturn(true);
        $reasonRepository = $this->prophesize(RepositoryInterface::class);
        $reasonRepository->findBy(['enabled' => true], ['position' => 'ASC'])->willReturn([$reason->reveal()]);

        $form = $this->prophesize(FormInterface::class);
        $form->handleRequest(Argument::any())->willReturn($form->reveal());
        $form->isSubmitted()->willReturn(true);
        $form->isValid()->willReturn(true);
        $form->getData()->willReturn(['reason' => 'damaged', 'extraDays' => '10', 'note' => null]);
        $formFactory = $this->prophesize(FormFactoryInterface::class);
        $formFactory->create(Argument::cetera())->willReturn($form->reveal());

        $manager = $this->prophesize(GracePeriodManagerInterface::class);
        $manager->grant(Argument::cetera())->willThrow(new UniqueConstraintViolationException(
            new class('Duplicate entry for key uniq_order_reason') extends AbstractException {
            },
            null,
        ));

        $adminUserData = $this->prophesize(RmaAdminUserData::class);
        $adminUserData->getAdminUserData()->willReturn(new OrderReturnChangeLogAuthor());

        $router = $this->prophesize(RouterInterface::class);
        $router->generate('sylius_admin_order_show', ['id' => 7])->willReturn('/admin/orders/7');

        $translator = $this->prophesize(TranslatorInterface::class);
        $translator->trans(Argument::cetera())->willReturnArgument(0);

        $controller = new AdminGracePeriodGrantController(
            $orderRepository->reveal(),
            $reasonRepository->reveal(),
            $manager->reveal(),
            $adminUserData->reveal(),
            $formFactory->reveal(),
            $router->reveal(),
            $translator->reveal(),
        );

        $request = Request::create('/admin/orders/7/grace-periods', 'POST');
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);

        $response = $controller($request, 7);

        self::assertSame('/admin/orders/7', $response->getTargetUrl());
        self::assertSame(
            ['madcoders_rma.admin.grace_period.flashes.concurrent_change'],
            $session->getFlashBag()->get('error'),
        );
    }
}
