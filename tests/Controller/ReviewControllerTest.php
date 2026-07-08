<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * Functional tests covering the public review pages and the live-component submit flow.
 */
final class ReviewControllerTest extends WebTestCase
{
    use InteractsWithLiveComponents;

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
        // The new-review form is a Live Component; drive it via its save action.
        $component = $this->createLiveComponent('ReviewFormComponent')
            ->submitForm([
                'review' => [
                    'companyName' => 'Charlie Bt.',
                    'rating' => 5,
                    'reviewText' => 'Nagyon elégedett vagyok a szolgáltatással.',
                    'authorEmail' => 'ugyfel@example.com',
                    'privacyConsent' => true,
                    'website' => '',
                ],
            ])
            ->call('save');

        // save() returns a redirect to the new review's detail page.
        self::assertTrue($component->response()->isRedirect());

        $saved = $this->em->getRepository(Review::class)->findOneBy(['companyName' => 'Charlie Bt.']);
        self::assertNotNull($saved);
        self::assertSame(5, $saved->getRating());
    }

    public function testNewPageRendersLiveComponentForm(): void
    {
        // /reviews/new hosts the live component; its real-time validation is
        // covered by ReviewTypeTest (form + honeypot). Here we assert the page
        // renders the component and its fields.
        $crawler = $this->client->request('GET', '/reviews/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller~="live"]');
        self::assertGreaterThan(0, $crawler->filter('input[name="review[companyName]"]')->count());
        // The honeypot field is present but hidden from real users.
        self::assertGreaterThan(0, $crawler->filter('input[name="review[website]"]')->count());
    }
}
