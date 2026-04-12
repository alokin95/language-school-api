<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use App\Student\Application\Query\PreviewStudentsImport\PreviewStudentsImport;
use App\Student\Application\Query\PreviewStudentsImport\PreviewStudentsImportHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PreviewStudentsImportController extends AbstractController
{
    public function __construct(
        private readonly PreviewStudentsImportHandler $handler,
    ) {
    }

    #[Route('/api/students/import/preview', name: 'api_students_import_preview', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $file = $request->files->get('file');

        if (!$file) {
            return new JsonResponse(['error' => 'File is required'], Response::HTTP_BAD_REQUEST);
        }

        $query = new PreviewStudentsImport($file->getPathname());

        $generator = $this->handler->handle($query);

        $students = iterator_to_array($generator);

        return $this->json([
            'data' => $students,
        ]);
    }
}
