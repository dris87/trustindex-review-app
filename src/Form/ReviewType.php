<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form for submitting a new {@see Review}.
 *
 * Validation rules are declared on the entity, so this class only describes the
 * fields and widgets. The rating uses a ChoiceType (1–5) so the widget itself
 * cannot submit an out-of-range value.
 */
final class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('companyName', TextType::class, [
                'label' => 'Cég neve',
                'attr' => ['placeholder' => 'Pl. Trustindex Kft.'],
            ])
            ->add('rating', ChoiceType::class, [
                'label' => 'Értékelés',
                'choices' => [
                    '★★★★★ (5)' => 5,
                    '★★★★ (4)' => 4,
                    '★★★ (3)' => 3,
                    '★★ (2)' => 2,
                    '★ (1)' => 1,
                ],
                'expanded' => true,
                'multiple' => false,
                'placeholder' => false,
            ])
            ->add('reviewText', TextareaType::class, [
                'label' => 'Vélemény',
                'attr' => ['rows' => 5, 'placeholder' => 'Írd le a tapasztalataidat...'],
            ])
            ->add('authorEmail', EmailType::class, [
                'label' => 'E-mail címed',
                'attr' => ['placeholder' => 'nev@example.com'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Review::class,
        ]);
    }
}
