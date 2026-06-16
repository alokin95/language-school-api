<?php

declare(strict_types=1);

namespace App\Tests\Student\Acceptance;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setup: bin/console doctrine:database:create --env=test
 *        bin/console doctrine:migrations:migrate --env=test --no-interaction
 */
class CreateStudentTest extends WebTestCase
{
    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $client->getContainer()->get(EntityManagerInterface::class)
            ->getConnection()->executeStatement('DELETE FROM students');
        self::ensureKernelShutdown();
    }

    public function testCreatesStudentReturns201WithId(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/students', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'firstName' => 'Ana',
            'lastName' => 'Petrović',
        ]));

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());

        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $body);
        $this->assertNotEmpty($body['id']);
    }

    public function testResponseIncludesLocationHeader(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/students', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'firstName' => 'Marko',
            'lastName' => 'Nikolić',
        ]));

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());

        $location = $client->getResponse()->headers->get('Location');
        $this->assertNotEmpty($location);
        $this->assertStringStartsWith('/api/students/', $location);
    }

    public function testCreatesStudentWithOptionalFields(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/students', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'firstName' => 'Jovana',
            'lastName' => 'Đorđević',
            'nickname' => 'Joca',
            'email' => 'jovana@gmail.com',
            'phone' => '+381641234567',
        ]));

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());
    }

    public function testMissingFirstNameReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/students', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'lastName' => 'Petrović',
        ]));

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }

    public function testMissingLastNameReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/students', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'firstName' => 'Ana',
        ]));

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }

    public function testEmptyBodyReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/students', content: '{}', server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }
}
