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

namespace Madcoders\SyliusRmaPlugin\Form\Type;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Madcoders\SyliusRmaPlugin\Entity\OrderReturnReasonInterface;
use Madcoders\SyliusRmaPlugin\Entity\SeasonalReturnDeadlineInterface;
use Sylius\Bundle\ChannelBundle\Form\Type\ChannelChoiceType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Admin form for a seasonal return deadline rule (#99).
 *
 * Only the value that matches the chosen type is kept: switching a rule from "days" to "until
 * date" clears the days (and the other way round), so a stale value can never take effect.
 */
final class SeasonalReturnDeadlineType extends AbstractType
{
    /**
     * @param class-string<SeasonalReturnDeadlineInterface> $dataClass
     * @param class-string<OrderReturnReasonInterface> $reasonClass
     */
    public function __construct(
        private readonly string $dataClass,
        private readonly string $reasonClass,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.name',
                'constraints' => [
                    new NotBlank(message: 'madcoders_rma.validator.seasonal_deadline.name.not_blank'),
                    new Length(max: 255),
                ],
            ])
            ->add('enabled', CheckboxType::class, [
                'required' => false,
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.enabled',
            ])
            ->add('channels', ChannelChoiceType::class, [
                'multiple' => true,
                'expanded' => true,
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.channels',
                'constraints' => [
                    new Count(min: 1, minMessage: 'madcoders_rma.validator.seasonal_deadline.channels.min'),
                ],
            ])
            ->add('reasons', EntityType::class, [
                'class' => $this->reasonClass,
                // A reason without a deadline is never offered, so a rule cannot apply to it.
                'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository
                    ->createQueryBuilder('reason')
                    ->andWhere('reason.deadlineToReturn IS NOT NULL'),
                'multiple' => true,
                'expanded' => true,
                'choice_label' => static fn (OrderReturnReasonInterface $reason): string => (string) ($reason->getName() ?? $reason->getCode()),
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.reasons',
                'constraints' => [
                    new Count(min: 1, minMessage: 'madcoders_rma.validator.seasonal_deadline.reasons.min'),
                ],
            ])
            ->add('placedFrom', DateType::class, [
                'widget' => 'single_text',
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.placed_from',
                'constraints' => [
                    new NotBlank(message: 'madcoders_rma.validator.seasonal_deadline.placed_from.not_blank'),
                ],
            ])
            ->add('placedTo', DateType::class, [
                'widget' => 'single_text',
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.placed_to',
                'constraints' => [
                    new NotBlank(message: 'madcoders_rma.validator.seasonal_deadline.placed_to.not_blank'),
                ],
            ])
            ->add('type', ChoiceType::class, [
                'expanded' => true,
                // A request without the radio group would otherwise map null into setType(string).
                'empty_data' => SeasonalReturnDeadlineInterface::TYPE_DAYS,
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.type',
                'help' => 'madcoders_rma.admin.seasonal_deadline.form.type_help',
                'choices' => [
                    'madcoders_rma.admin.seasonal_deadline.type.days' => SeasonalReturnDeadlineInterface::TYPE_DAYS,
                    'madcoders_rma.admin.seasonal_deadline.type.until_date' => SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE,
                ],
            ])
            ->add('days', IntegerType::class, [
                'required' => false,
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.days',
                'invalid_message' => 'madcoders_rma.validator.seasonal_deadline.days.range',
                'attr' => [
                    'min' => SeasonalReturnDeadlineInterface::MIN_DAYS,
                    'max' => SeasonalReturnDeadlineInterface::MAX_DAYS,
                ],
            ])
            ->add('untilDate', DateType::class, [
                'required' => false,
                'widget' => 'single_text',
                'label' => 'madcoders_rma.admin.seasonal_deadline.form.until_date',
            ])
        ;

        // Same reasoning as ReturnReasonFormType: the code is immutable once the rule exists.
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $rule = $event->getData();

            $event->getForm()->add('code', TextType::class, [
                'label' => 'sylius.ui.code',
                'required' => true,
                'disabled' => $rule instanceof SeasonalReturnDeadlineInterface && null !== $rule->getId(),
                'constraints' => [
                    new NotBlank(message: 'madcoders_rma.validator.code.not_blank'),
                    new Length(max: 255),
                ],
            ]);
        });

        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event): void {
            $rule = $event->getData();
            if (!$rule instanceof SeasonalReturnDeadlineInterface) {
                return;
            }

            if (SeasonalReturnDeadlineInterface::TYPE_DAYS === $rule->getType()) {
                $rule->setUntilDate(null);
            } else {
                $rule->setDays(null);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => $this->dataClass,
            'constraints' => [
                new UniqueEntity(fields: ['code'], errorPath: 'code', message: 'madcoders_rma.validator.seasonal_deadline.code.unique'),
                new Callback(self::validateRule(...)),
            ],
        ]);
    }

    public static function validateRule(mixed $rule, ExecutionContextInterface $context): void
    {
        if (!$rule instanceof SeasonalReturnDeadlineInterface) {
            return;
        }

        $placedFrom = $rule->getPlacedFrom();
        $placedTo = $rule->getPlacedTo();
        if (null !== $placedFrom && null !== $placedTo && $placedTo->format('Y-m-d') < $placedFrom->format('Y-m-d')) {
            $context->buildViolation('madcoders_rma.validator.seasonal_deadline.placed_to.before_placed_from')
                ->atPath('placedTo')
                ->addViolation()
            ;
        }

        if (SeasonalReturnDeadlineInterface::TYPE_DAYS === $rule->getType()) {
            $days = $rule->getDays();
            if (null === $days || $days < SeasonalReturnDeadlineInterface::MIN_DAYS || $days > SeasonalReturnDeadlineInterface::MAX_DAYS) {
                $context->buildViolation('madcoders_rma.validator.seasonal_deadline.days.range')
                    ->atPath('days')
                    ->addViolation()
                ;
            }

            return;
        }

        if (SeasonalReturnDeadlineInterface::TYPE_UNTIL_DATE !== $rule->getType()) {
            $context->buildViolation('madcoders_rma.validator.seasonal_deadline.type.invalid')
                ->atPath('type')
                ->addViolation()
            ;

            return;
        }

        $untilDate = $rule->getUntilDate();
        if (null === $untilDate) {
            $context->buildViolation('madcoders_rma.validator.seasonal_deadline.until_date.not_blank')
                ->atPath('untilDate')
                ->addViolation()
            ;

            return;
        }

        if (null !== $placedTo && $untilDate->format('Y-m-d') < $placedTo->format('Y-m-d')) {
            $context->buildViolation('madcoders_rma.validator.seasonal_deadline.until_date.before_placed_to')
                ->atPath('untilDate')
                ->addViolation()
            ;
        }
    }

    public function getBlockPrefix(): string
    {
        return 'madcoders_rma_seasonal_return_deadline';
    }
}
