<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\Exception\NotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

use function sprintf;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final readonly class ExceptionListener
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        [$statusCode, $title] = match (true) {
            $exception instanceof InvalidArgumentException => [Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Entity'],
            $exception instanceof DomainException => [Response::HTTP_CONFLICT,              'Conflict'],
            $exception instanceof NotFoundException => [Response::HTTP_NOT_FOUND,             'Not Found'],
            default => [null, null],
        };

        if ($statusCode === null) {
            return;
        }

        $detail = $this->translate($exception);

        $event->setResponse(new JsonResponse(
            [
                'type' => sprintf('/errors/%d', $statusCode),
                'title' => $title,
                'status' => $statusCode,
                'detail' => $detail,
            ],
            $statusCode,
            ['Content-Type' => 'application/problem+json'],
        ));
    }

    private function translate(InvalidArgumentException|DomainException|NotFoundException $exception): string
    {
        return $this->translator->trans(
            $exception->translationKey,
            $exception->parameters,
            'exceptions',
        );
    }
}
