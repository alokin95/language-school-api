<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GetPackageController extends AbstractController
{
    #[Route(path: '/api/packages/{id}', name: 'packages.get', methods: ['GET'])]
    public function __invoke(string $id): JsonResponse
    {
        // TODO: wire to GetPackage query when backend is ready
        return $this->json([], Response::HTTP_NOT_IMPLEMENTED);
    }
}
