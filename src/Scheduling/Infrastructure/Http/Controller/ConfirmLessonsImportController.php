<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Http\Controller;

use App\Scheduling\Application\Command\ConfirmLessonsImport\ConfirmLessonImportCollection;
use App\Scheduling\Application\Command\ConfirmLessonsImport\ConfirmLessonsImport;
use App\Shared\Application\Command\CommandBus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class ConfirmLessonsImportController extends AbstractController
{
    public function __construct(
        private readonly CommandBus $commandBus,
    ) {
    }

    #[Route('/api/lessons/import', name: 'api_lessons_import', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] ConfirmLessonImportCollection $lessonCollection): Response
    {
        $command = new ConfirmLessonsImport($lessonCollection);

        $this->commandBus->dispatch($command);

        return new StreamedJsonResponse([], 201);
    }
}
