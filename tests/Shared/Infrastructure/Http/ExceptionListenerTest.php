<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\Exception\NotFoundException;
use App\Shared\Infrastructure\Http\ExceptionListener;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

final class ExceptionListenerTest extends TestCase
{
    private ExceptionListener $listener;

    protected function setUp(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $this->listener = new ExceptionListener($translator);
    }

    public function testInvalidArgumentExceptionReturns422(): void
    {
        $event = $this->makeEvent(new InvalidArgumentException('package.name_empty'));

        $this->listener->onKernelException($event);

        $response = $event->getResponse();
        $this->assertNotNull($response);
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        $this->assertSame('application/problem+json', $response->headers->get('Content-Type'));

        $body = json_decode($response->getContent(), true);
        $this->assertSame(422, $body['status']);
        $this->assertSame('Unprocessable Entity', $body['title']);
    }

    public function testNotFoundExceptionReturns404(): void
    {
        $event = $this->makeEvent(new NotFoundException('student.id_empty'));

        $this->listener->onKernelException($event);

        $response = $event->getResponse();
        $this->assertNotNull($response);
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());

        $body = json_decode($response->getContent(), true);
        $this->assertSame(404, $body['status']);
        $this->assertSame('Not Found', $body['title']);
    }

    public function testDomainExceptionReturns409(): void
    {
        $event = $this->makeEvent(new DomainException('package.name_already_exists', ['name' => 'Test']));

        $this->listener->onKernelException($event);

        $response = $event->getResponse();
        $this->assertNotNull($response);
        $this->assertSame(Response::HTTP_CONFLICT, $response->getStatusCode());

        $body = json_decode($response->getContent(), true);
        $this->assertSame(409, $body['status']);
        $this->assertSame('Conflict', $body['title']);
    }

    public function testNonDomainExceptionIsIgnored(): void
    {
        $event = $this->makeEvent(new RuntimeException('Something broke'));

        $this->listener->onKernelException($event);

        $this->assertNull($event->getResponse());
    }

    public function testWrappedDomainExceptionIsUnwrapped(): void
    {
        $domain = new InvalidArgumentException('package.name_empty');
        $wrapper = new RuntimeException('bus error', previous: $domain);

        $event = $this->makeEvent($wrapper);

        $this->listener->onKernelException($event);

        $response = $event->getResponse();
        $this->assertNotNull($response);
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    public function testResponseBodyContainsProblemDetailsFields(): void
    {
        $event = $this->makeEvent(new InvalidArgumentException('package.name_empty'));

        $this->listener->onKernelException($event);

        $body = json_decode($event->getResponse()->getContent(), true);
        $this->assertArrayHasKey('type', $body);
        $this->assertArrayHasKey('title', $body);
        $this->assertArrayHasKey('status', $body);
        $this->assertArrayHasKey('detail', $body);
    }

    public function testTypeUriDerivedFromTranslationKey(): void
    {
        $event = $this->makeEvent(new InvalidArgumentException('package.name_empty'));
        $this->listener->onKernelException($event);
        $body = json_decode($event->getResponse()->getContent(), true);
        $this->assertSame('/errors/package/name-empty', $body['type']);

        $event = $this->makeEvent(new DomainException('package.name_already_exists'));
        $this->listener->onKernelException($event);
        $body = json_decode($event->getResponse()->getContent(), true);
        $this->assertSame('/errors/package/name-already-exists', $body['type']);
    }

    private function makeEvent(Throwable $exception): ExceptionEvent
    {
        $kernel = $this->createStub(HttpKernelInterface::class);

        return new ExceptionEvent($kernel, Request::create('/'), HttpKernelInterface::MAIN_REQUEST, $exception);
    }
}
