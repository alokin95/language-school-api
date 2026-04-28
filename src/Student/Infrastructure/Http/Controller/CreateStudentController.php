<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use App\Student\Application\Command\CreateStudent\CreateStudentHandler;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Infrastructure\Http\Request\CreateStudentRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class CreateStudentController extends AbstractController
{
    public function __construct(
        private readonly StudentIdGenerator $studentIdGenerator,
        private readonly CreateStudentHandler $createStudentHandler,
    ) {
    }

    #[Route('/api/students', name: 'api_students', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] CreateStudentRequest $createStudentDto): Response
    {
        $studentId = $this->studentIdGenerator->getNextId();

        $this->createStudentHandler->handle($createStudentDto->toCommand($studentId));

        return $this->json(
            ['id' => $studentId->value],
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_student_get', ['id' => $studentId->value])],
        );
    }
}
