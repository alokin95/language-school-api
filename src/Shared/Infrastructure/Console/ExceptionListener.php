<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Console;

use App\Shared\Domain\Exception\DomainExceptionInterface;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\Exception\NotFoundException;
use Symfony\Component\Console\Event\ConsoleErrorEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Translation\TranslatorInterface;

use function sprintf;

#[AsEventListener(event: 'console.error', priority: 10)]
final readonly class ExceptionListener
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function onConsoleError(ConsoleErrorEvent $event): void
    {
        $exception = $event->getError();

        if (!$exception instanceof DomainExceptionInterface) {
            return;
        }

        $message = $this->translator->trans(
            $exception->translationKey,
            $exception->parameters,
            'exceptions',
        );

        $event->getOutput()->writeln(sprintf('<error>%s</error>', $message));

        $event->setExitCode(match (true) {
            $exception instanceof InvalidArgumentException => 2,
            $exception instanceof NotFoundException        => 3,
            default                                        => 4,
        });
    }
}
