<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Http\Controller;

use App\Scheduling\Application\Command\Import\ConfirmLessonsImport\ConfirmLessonImportCollection;
use App\Scheduling\Application\Command\Import\ConfirmLessonsImport\ConfirmLessonsImport;
use App\Scheduling\Application\Command\Import\ConfirmLessonsImport\ConfirmLessonsImportHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class ConfirmLessonsImportController extends AbstractController
{
    public function __construct(
        private readonly ConfirmLessonsImportHandler $handler,
    ) {
    }

    #[Route('/api/lessons/import', name: 'api_lessons_import', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] ConfirmLessonImportCollection $lessonCollection): Response
    {
        $command = new ConfirmLessonsImport($lessonCollection);

        $this->handler->handle($command);

        return new StreamedJsonResponse([], 201);
    }
}
