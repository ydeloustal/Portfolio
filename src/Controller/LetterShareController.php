<?php

namespace App\Controller;

use App\Entity\Letter;
use App\Service\LetterService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Lien de partage signé et temporaire vers le PDF d'une lettre. */
final class LetterShareController
{
    #[Route('/lettre/{id}.pdf', name: 'letter_shared_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function __invoke(int $id, Request $request, UriSigner $signer, EntityManagerInterface $em, LetterService $letters): Response
    {
        $letter = $em->find(Letter::class, $id);
        if (!$letter || !$signer->checkRequest($request)) {
            throw new NotFoundHttpException();
        }

        return new Response($letters->pdf($letter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ResponseHeaderBag::makeDisposition('inline', $letters->filename($letter)),
            'X-Robots-Tag' => 'noindex',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
