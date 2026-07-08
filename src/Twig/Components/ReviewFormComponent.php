<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Review;
use App\Form\ReviewType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * Live (Livewire-style) component wrapping the review form.
 *
 * It re-renders over AJAX as the user types, so validation errors appear without
 * a full page reload. On a valid submit it persists the review, sets the success
 * flash and redirects to the new review's detail page — the same outcome as the
 * non-JS fallback controller, so behaviour is consistent with or without JS.
 */
#[AsLiveComponent]
final class ReviewFormComponent
{
    use ComponentWithFormTrait;
    use DefaultActionTrait;

    /**
     * The entity being edited. Kept as a component property so its data survives
     * the AJAX round-trips (ComponentWithFormTrait rebuilds the form around it).
     */
    private ?Review $review = null;

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[PostMount]
    public function postMount(): void
    {
        $this->review ??= new Review();
    }

    protected function instantiateForm(): FormInterface
    {
        return $this->formFactory->create(ReviewType::class, $this->review ?? new Review());
    }

    /**
     * Validate + persist. On success redirects to the detail page with a flash;
     * on failure the form re-renders in place with the validation errors.
     *
     * The honeypot field (`website`) is validated by the Blank constraint in the
     * form: a bot that fills it makes the form invalid, so submitForm() rejects
     * the submission (HTTP 422) before anything is persisted.
     */
    #[LiveAction]
    public function save(): Response
    {
        $this->submitForm();

        /** @var Review $review */
        $review = $this->getForm()->getData();

        $this->entityManager->persist($review);
        $this->entityManager->flush();

        /** @var FlashBagAwareSessionInterface $session */
        $session = $this->requestStack->getSession();
        $session->getFlashBag()->add('success', 'Köszönjük a véleményed!');

        return new RedirectResponse(
            $this->urlGenerator->generate('review_show', ['id' => $review->getId()])
        );
    }
}
