<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GetStudentController extends AbstractController
{
    #[Route('/api/students/{id}', name: 'api_student_get', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        return $this->json([]);
    }
}
