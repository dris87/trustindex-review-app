<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests covering the public review pages and the (non-JS) submit flow.
 */
final class ReviewControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        // createClient() boots the kernel; getContainer() then returns the test container.
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function seedReview(string $company = 'Teszt Kft.', int $rating = 5): Review
    {
        $review = (new Review())
            ->setCompanyName($company)
            ->setRating($rating)
            ->setReviewText('Egy kellően hosszú teszt vélemény szöveg.')
            ->setAuthorEmail('teszt@example.com');

        $this->em->persist($review);
        $this->em->flush();

        return $review;
    }

    public function testIndexPageLoads(): void
    {
        $this->seedReview('Alpha Kft.', 4);

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Vélemények');
        self::assertSelectorTextContains('body', 'Alpha Kft.');
    }

    public function testCompaniesStatisticsPageLoads(): void
    {
        $this->seedReview('Alpha Kft.', 5);
        $this->seedReview('Alpha Kft.', 3);

        $this->client->request('GET', '/companies');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Cégek összesített statisztikája');
        self::assertSelectorTextContains('body', 'Alpha Kft.');
    }

    public function testShowPageLoads(): void
    {
        $review = $this->seedReview('Bravo Zrt.', 2);

        $this->client->request('GET', '/reviews/'.$review->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Bravo Zrt.');
    }

    public function testShowPageReturns404ForUnknownReview(): void
    {
        $this->client->request('GET', '/reviews/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testSubmitValidReviewPersistsAndRedirects(): void
    {
        $this->client->request('GET', '/reviews/new');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Vélemény beküldése', [
            'review[companyName]' => 'Charlie Bt.',
            'review[rating]' => 5,
            'review[reviewText]' => 'Nagyon elégedett vagyok a szolgáltatással.',
            'review[authorEmail]' => 'ugyfel@example.com',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Köszönjük a véleményed!');
        self::assertSelectorTextContains('body', 'Charlie Bt.');

        $saved = $this->em->getRepository(Review::class)->findOneBy(['companyName' => 'Charlie Bt.']);
        self::assertNotNull($saved);
        self::assertSame(5, $saved->getRating());
    }

    public function testSubmitInvalidReviewShowsValidationErrors(): void
    {
        $this->client->request('GET', '/reviews/new');

        $this->client->submitForm('Vélemény beküldése', [
            'review[companyName]' => '',
            'review[reviewText]' => '',
            'review[authorEmail]' => 'not-an-email',
        ]);

        // Invalid submit re-renders the form with HTTP 422 (Symfony's status for
        // an unprocessable form), does not redirect, and shows the error messages.
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.invalid-feedback, ul li, .form-error-message');
        self::assertSelectorTextContains('body', 'Kérjük, add meg a cég nevét.');
    }
}
