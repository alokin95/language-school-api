<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Http\Controller;

use App\Scheduling\Application\Query\ListStudentDraft\ListStudentDraft;
use App\Shared\Application\Query\PaginatedResult;
use App\Shared\Application\Query\QueryBus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class ListStudentDraftController extends AbstractController
{
    public function __construct(private readonly QueryBus $bus)
    {
    }

    #[Route('/api/students/draft', name: 'api_student_draft_list', methods: ['GET'])]
    public function __invoke(#[MapQueryString] ListStudentDraft $query = new ListStudentDraft()): JsonResponse
    {
        /** @var PaginatedResult $result */
        $result = $this->bus->query($query);

        return $this->json([
            'items' => $result->items,
            'total' => $result->total,
            'page' => $result->page,
            'perPage' => $result->perPage,
            'totalPages' => $result->totalPages(),
        ], Response::HTTP_OK);
    }
}
