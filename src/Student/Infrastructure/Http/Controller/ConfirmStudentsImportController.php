<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentImportDto;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentsImport;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentsImportHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class ConfirmStudentsImportController extends AbstractController
{
    public function __construct(
        private readonly ConfirmStudentsImportHandler $handler,
    ) {
    }

    #[Route('/api/students/import', name: 'api_students_import_confirm', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] ConfirmStudentsImport $command): JsonResponse
    {
        $this->handler->handle($command);

        return $this->json([], Response::HTTP_CREATED);
    }
}
