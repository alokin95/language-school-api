<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Domain\Exception\DomainExceptionInterface;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\Exception\NotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

use function str_replace;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final readonly class ExceptionListener
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $this->findDomainException($event->getThrowable());

        if ($exception === null) {
            return;
        }

        [$statusCode, $title] = match (true) {
            $exception instanceof InvalidArgumentException => [Response::HTTP_UNPROCESSABLE_ENTITY, 'Unprocessable Entity'],
            $exception instanceof NotFoundException        => [Response::HTTP_NOT_FOUND, 'Not Found'],
            default                                        => [Response::HTTP_CONFLICT, 'Conflict'],
        };

        $event->setResponse(new JsonResponse(
            [
                'type'   => '/errors/' . str_replace(['.', '_'], ['/', '-'], $exception->translationKey),
                'title'  => $title,
                'status' => $statusCode,
                'detail' => $this->translator->trans(
                    $exception->translationKey,
                    $exception->parameters,
                    'exceptions',
                ),
            ],
            $statusCode,
            ['Content-Type' => 'application/problem+json'],
        ));
    }

    private function findDomainException(Throwable $e): ?DomainExceptionInterface
    {
        while ($e !== null) {
            if ($e instanceof DomainExceptionInterface) {
                return $e;
            }
            $e = $e->getPrevious();
        }

        return null;
    }
}
