<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Public-facing review pages: list (with search), submit, detail and per-company.
 *
 * @author Lamos András <lamos.andras@gmail.com>
 * @copyright © 2026 Lamos András
 */
final class ReviewController extends AbstractController
{
    #[Route('/', name: 'review_index', methods: ['GET'])]
    public function index(Request $request, ReviewRepository $reviews): Response
    {
        $search = $request->query->get('q');

        return $this->render('review/index.html.twig', [
            'reviews' => $reviews->findForList($search),
            'search' => $search,
        ]);
    }

    #[Route('/reviews/new', name: 'review_new', methods: ['GET'])]
    public function new(): Response
    {
        // The page hosts the ReviewFormComponent (a Live Component), which does
        // its own validation and persistence in its save() action.
        return $this->render('review/new.html.twig');
    }

    #[Route('/reviews/{id}', name: 'review_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Review $review): Response
    {
        return $this->render('review/show.html.twig', [
            'review' => $review,
        ]);
    }

    #[Route('/companies/{companyName}', name: 'company_reviews', methods: ['GET'])]
    public function byCompany(string $companyName, ReviewRepository $reviews): Response
    {
        $companyReviews = $reviews->findByCompany($companyName);

        if ([] === $companyReviews) {
            throw $this->createNotFoundException(sprintf('Nincs vélemény a(z) "%s" céghez.', $companyName));
        }

        return $this->render('review/by_company.html.twig', [
            'companyName' => $companyName,
            'reviews' => $companyReviews,
            'distribution' => $reviews->getRatingDistribution($companyName),
        ]);
    }
}
