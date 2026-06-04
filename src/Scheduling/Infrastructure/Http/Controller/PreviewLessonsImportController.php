<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Http\Controller;

use App\Scheduling\Application\Query\PreviewLessonsImport\PreviewLessonsImport;
use App\Shared\Application\Query\QueryBus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Routing\Attribute\Route;

class PreviewLessonsImportController extends AbstractController
{
    public function __construct(
        private readonly QueryBus $bus,
    ) {
    }

    #[Route('/api/lessons/import/preview', name: 'api_lessons_import_preview', methods: ['POST'])]
    public function __invoke(#[MapUploadedFile] UploadedFile $file): Response
    {
        $query = new PreviewLessonsImport($file->getRealPath());

        $generator = $this->bus->query($query);

        return new StreamedJsonResponse([
            'data' => $generator,
        ]);
    }
}
