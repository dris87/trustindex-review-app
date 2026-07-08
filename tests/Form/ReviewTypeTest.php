<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Entity\Review;
use App\Form\ReviewType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Tests the review form, in particular the honeypot ("website") anti-spam field.
 *
 * Uses the real container (KernelTestCase) so the form is built exactly as in
 * production, with validation enabled.
 */
final class ReviewTypeTest extends KernelTestCase
{
    private FormFactoryInterface $formFactory;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->formFactory = static::getContainer()->get(FormFactoryInterface::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function validFields(): array
    {
        return [
            'companyName' => 'Teszt Kft.',
            'rating' => 5,
            'reviewText' => 'Egy kellően hosszú, érvényes vélemény szövege.',
            'authorEmail' => 'ugyfel@example.com',
            'privacyConsent' => true,
        ];
    }

    public function testValidSubmissionWithEmptyHoneypotIsValid(): void
    {
        $form = $this->formFactory->create(ReviewType::class, new Review(), ['csrf_protection' => false]);
        $form->submit($this->validFields() + ['website' => '']);

        self::assertTrue($form->isSynchronized());
        self::assertTrue($form->isValid());
    }

    public function testFilledHoneypotMakesFormInvalid(): void
    {
        $form = $this->formFactory->create(ReviewType::class, new Review(), ['csrf_protection' => false]);
        // A bot fills every field, including the hidden honeypot.
        $form->submit($this->validFields() + ['website' => 'http://spam.example']);

        self::assertTrue($form->isSynchronized());
        self::assertFalse($form->isValid());
        self::assertGreaterThan(0, $form->get('website')->getErrors()->count());
    }

    public function testMissingPrivacyConsentMakesFormInvalid(): void
    {
        $fields = $this->validFields();
        $fields['privacyConsent'] = false;

        $form = $this->formFactory->create(ReviewType::class, new Review(), ['csrf_protection' => false]);
        $form->submit($fields);

        self::assertTrue($form->isSynchronized());
        self::assertFalse($form->isValid());
        self::assertGreaterThan(0, $form->get('privacyConsent')->getErrors()->count());
    }

    public function testHoneypotFieldIsNotMappedToEntity(): void
    {
        $review = new Review();
        $form = $this->formFactory->create(ReviewType::class, $review, ['csrf_protection' => false]);
        $form->submit($this->validFields() + ['website' => '']);

        // The honeypot must never leak into the persisted entity.
        self::assertFalse(property_exists($review, 'website'));
    }
}
