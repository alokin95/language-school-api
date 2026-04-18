<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use App\Student\Application\Command\CreateStudent\CreateStudentDto;
use App\Student\Application\Command\CreateStudent\StudentCreator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class CreateStudentController extends AbstractController
{
    public function __construct(private readonly StudentCreator $studentCreator)
    {
    }

    #[Route('/api/students', name: 'api_students', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] CreateStudentDto $createStudentDto): Response
    {
        $studentId = $this->studentCreator->create($createStudentDto);

        return $this->json(
            ['id' => $studentId->value],
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_student_get', ['id' => $studentId->value])],
        );
    }
}
