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
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreatePackageController extends AbstractController
{
    public function __construct(
        private readonly CreatePackageCommandHandler $commandHandler,
        private readonly PackageIdGenerator $idGenerator,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route(path: 'api/packages', name: 'packages.create', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] CreatePackageRequest $request): JsonResponse
    {
        $id = $this->idGenerator->generateId();
        $command = $request->toCommand($id->value);

        $violations = $this->validator->validate($command);
        if (count($violations) > 0) {
            throw new UnprocessableEntityHttpException((string) $violations);
        }

        $this->commandHandler->handle($command);

        return $this->json(
            ['id' => $id->value],
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('packages.create', ['id' => $id->value])],
        );
    }
}
