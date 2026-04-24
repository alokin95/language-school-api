<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Http\Controller;

use App\Package\Application\CreatePackage\CreatePackageCommandHandler;
use App\Package\Domain\Repository\PackageIdGenerator;
use App\Package\Infrastructure\Http\Request\CreatePackageRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class CreatePackageController extends AbstractController
{
    public function __construct(
        private readonly CreatePackageCommandHandler $commandHandler,
        private readonly PackageIdGenerator $idGenerator,
    ) {
    }

    #[Route(path: 'api/packages', name: 'packages.create', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] CreatePackageRequest $request): JsonResponse
    {
        $id = $this->idGenerator->generateId();

        $this->commandHandler->handle($request->toCommand($id->value));

        return $this->json(
            ['id' => $id->value],
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('packages.create', ['id' => $id->value])],
        );
    }
}
