<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Blank;
use Symfony\Component\Validator\Constraints\IsTrue;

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
            ])
            // Mandatory GDPR consent. Not mapped to the entity; IsTrue makes it
            // required (the review cannot be submitted without ticking it).
            ->add('privacyConsent', CheckboxType::class, [
                'label' => 'Elfogadom az adatkezelési tájékoztatót.',
                'mapped' => false,
                'required' => true,
                'constraints' => [new IsTrue(message: 'Az adatkezelési tájékoztató elfogadása kötelező.')],
            ])
            // Honeypot: a decoy field hidden from real users via CSS. Bots fill
            // every field, so a non-empty value here means the submission is spam.
            // Not mapped to the entity; must stay blank to pass validation.
            ->add('website', TextType::class, [
                'label' => 'Weboldal',
                'required' => false,
                'mapped' => false,
                'constraints' => [new Blank(message: 'Spam észlelve.')],
                'attr' => ['autocomplete' => 'off', 'tabindex' => '-1'],
                'row_attr' => ['class' => 'd-none', 'aria-hidden' => 'true'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Review::class,
        ]);
    }
}
