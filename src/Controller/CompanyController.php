<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ReviewRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CompanyController extends AbstractController
{
    #[Route('/companies', name: 'company_index', methods: ['GET'])]
    public function index(ReviewRepository $reviews): Response
    {
        return $this->render('company/index.html.twig', [
            'companies' => $reviews->getCompanyStatistics(),
        ]);
    }
}
