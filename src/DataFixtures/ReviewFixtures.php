<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Review;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo reviews so the app is not empty on first launch and the /companies
 * statistics are immediately meaningful.
 *
 * The data is deterministic (no randomness): several companies with a known
 * spread of ratings, which makes the average and ordering easy to eyeball.
 */
final class ReviewFixtures extends Fixture
{
    /**
     * @var list<array{company: string, rating: int, email: string, text: string}>
     */
    private const REVIEWS = [
        ['company' => 'Trustindex Kft.', 'rating' => 5, 'email' => 'anna@example.com', 'text' => 'Kiváló szolgáltatás, a review widget pár perc alatt beállt az oldalunkra. Nagyon elégedettek vagyunk.'],
        ['company' => 'Trustindex Kft.', 'rating' => 5, 'email' => 'bela@example.com', 'text' => 'Gyors ügyfélszolgálat, azonnal segítettek a Google integrációval.'],
        ['company' => 'Trustindex Kft.', 'rating' => 4, 'email' => 'csaba@example.com', 'text' => 'Jó eszköz, csak a kezdeti beállítás volt kicsit összetett.'],

        ['company' => 'Gyors Futár Zrt.', 'rating' => 2, 'email' => 'dora@example.com', 'text' => 'A csomag két nap késéssel érkezett, pedig expressz szállítást kértem.'],
        ['company' => 'Gyors Futár Zrt.', 'rating' => 3, 'email' => 'edit@example.com', 'text' => 'Átlagos élmény, a futár kedves volt, de a követés pontatlan.'],
        ['company' => 'Gyors Futár Zrt.', 'rating' => 1, 'email' => 'ferenc@example.com', 'text' => 'Sérülten kaptam meg a terméket, a reklamáció is nehézkes volt.'],

        ['company' => 'Zöld Kert Kertészet', 'rating' => 5, 'email' => 'gabor@example.com', 'text' => 'Csodálatos növényeket kaptam, mind egészségesen érkezett. Csak ajánlani tudom!'],
        ['company' => 'Zöld Kert Kertészet', 'rating' => 4, 'email' => 'hanna@example.com', 'text' => 'Szép választék és korrekt árak, a szállítás gyors volt.'],

        ['company' => 'Városi Kávézó', 'rating' => 4, 'email' => 'istvan@example.com', 'text' => 'Kellemes hely, finom kávé, barátságos kiszolgálás.'],
        ['company' => 'Városi Kávézó', 'rating' => 5, 'email' => 'julia@example.com', 'text' => 'A legjobb reggeli a városban, mindig szívesen visszatérek.'],
        ['company' => 'Városi Kávézó', 'rating' => 3, 'email' => 'karoly@example.com', 'text' => 'A kávé jó, de a helyszín kicsit zsúfolt tud lenni csúcsidőben.'],

        ['company' => 'Digitál Szerviz', 'rating' => 2, 'email' => 'laszlo@example.com', 'text' => 'A javítás elhúzódott, végül működik a laptop, de a kommunikáció hiányos volt.'],
    ];

    public function load(ObjectManager $manager): void
    {
        // Spread the created_at values across the past days so the "newest first"
        // ordering on the list page is visibly meaningful.
        $base = new \DateTimeImmutable('2026-06-01 09:00:00');

        foreach (self::REVIEWS as $i => $data) {
            $review = (new Review())
                ->setCompanyName($data['company'])
                ->setRating($data['rating'])
                ->setAuthorEmail($data['email'])
                ->setReviewText($data['text']);

            $manager->persist($review);
            $manager->flush();

            // Override the lifecycle-set timestamps to get a deterministic order.
            $createdAt = $base->modify(sprintf('+%d days', $i));
            $this->setTimestamps($review, $createdAt);
        }

        $manager->flush();
    }

    /**
     * The created_at/updated_at fields are managed by lifecycle callbacks, so we
     * set them via reflection to keep the demo timeline deterministic.
     */
    private function setTimestamps(Review $review, \DateTimeImmutable $createdAt): void
    {
        $reflection = new \ReflectionClass($review);

        foreach (['createdAt', 'updatedAt'] as $property) {
            $prop = $reflection->getProperty($property);
            $prop->setValue($review, $createdAt);
        }
    }
}
