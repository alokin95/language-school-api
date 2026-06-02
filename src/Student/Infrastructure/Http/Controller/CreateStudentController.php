<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Controller;

use App\Shared\Application\Command\CommandBus;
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
        private readonly CommandBus $commandBus,
    ) {
    }

    #[Route('/api/students', name: 'api_students', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] CreateStudentRequest $createStudentDto): Response
    {
        $studentId = $this->studentIdGenerator->getNextId();

        $this->commandBus->dispatch($createStudentDto->toCommand($studentId));

        return $this->json(
            ['id' => $studentId->value],
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_student_get', ['id' => $studentId->value])],
        );
    }
}
