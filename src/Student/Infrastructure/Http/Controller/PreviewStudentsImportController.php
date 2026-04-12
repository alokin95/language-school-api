<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use App\Student\Application\Query\PreviewStudentsImport\PreviewStudentsImport;
use App\Student\Application\Query\PreviewStudentsImport\PreviewStudentsImportHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\Routing\Attribute\Route;

class PreviewStudentsImportController extends AbstractController
{
    public function __construct(
        private readonly PreviewStudentsImportHandler $handler,
    ) {
    }

    #[Route('/api/students/import/preview', name: 'api_students_import_preview', methods: ['POST'])]
    public function __invoke(#[MapUploadedFile] UploadedFile $file): Response
    {
        $query = new PreviewStudentsImport($file->getRealPath());

        $generator = $this->handler->handle($query);

        $students = iterator_to_array($generator);

        return $this->json([
            'data' => $students,
        ]);
    }
}
