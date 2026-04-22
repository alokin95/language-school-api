<?php

declare(strict_types=1);

namespace App\Tests\Package\Acceptance;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Acceptance test — tests the HTTP adapter (controller) as the primary port to the use case.
 *
 * Acceptance test: the use case (CreatePackageCommandHandler) is already covered in the
 * Application layer. This class tests whether the HTTP adapter correctly translates
 * HTTP requests into commands and returns the right HTTP responses — status codes,
 * headers, and body format.
 * Symfony's WebTestCase boots the kernel in-process (no real HTTP server), but drives
 * the full HTTP stack: routing → controller → handler → DB.
 * This class is an acceptance test because it verifies the HTTP contract,
 * not domain logic.
 *
 * Setup: bin/console doctrine:database:create --env=test
 *        bin/console doctrine:migrations:migrate --env=test --no-interaction
 */
class CreatePackageTest extends WebTestCase
{
    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $client->getContainer()->get(EntityManagerInterface::class)
            ->getConnection()->executeStatement('DELETE FROM packages');
        self::ensureKernelShutdown();
    }

    public function testCreatesPackageReturns201WithId(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'name' => 'Italian A1',
            'pricingModel' => 'flat-rate',
            'priceAmount' => 18000,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 2,
            'numberOfLessons' => 20,
            'durationInDays' => 90,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]));

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());

        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $body);
        $this->assertNotEmpty($body['id']);
    }

    public function testCreatesPackageWithInstallmentPlan(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            'name' => 'Monthly plan',
            'pricingModel' => 'flat-rate',
            'priceAmount' => 18000,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 2,
            'numberOfLessons' => 20,
            'durationInDays' => 90,
            'installmentEveryN' => 30,
            'installmentUnit' => 'days',
            'installmentAmount' => 6000,
            'notes' => 'Monthly billing',
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());
    }

    public function testCreatesOpenEndedPackage(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            'name' => 'Pay as you go',
            'pricingModel' => 'per-lesson',
            'priceAmount' => 1500,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 1,
            'numberOfLessons' => null,
            'durationInDays' => null,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());
    }

    public function testResponseIncludesLocationHeader(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            'name' => 'With location',
            'pricingModel' => 'flat-rate',
            'priceAmount' => 12000,
            'priceCurrency' => 'EUR',
            'weeklyFrequency' => 3,
            'numberOfLessons' => 24,
            'durationInDays' => 90,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());
        $this->assertNotEmpty($client->getResponse()->headers->get('Location'));
    }

    public function testMissingRequiredFieldReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            // name is missing
            'pricingModel' => 'flat-rate',
            'priceAmount' => 18000,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 2,
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }

    public function testInvalidPricingModelReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            'name' => 'Bad pricing',
            'pricingModel' => 'unknown-model',
            'priceAmount' => 18000,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 2,
            'numberOfLessons' => null,
            'durationInDays' => null,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }

    public function testInvalidCurrencyReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            'name' => 'Bad currency',
            'pricingModel' => 'flat-rate',
            'priceAmount' => 18000,
            'priceCurrency' => 'DOGE',
            'weeklyFrequency' => 2,
            'numberOfLessons' => null,
            'durationInDays' => null,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }

    public function testWeeklyFrequencyAbove7Returns500(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: json_encode([
            'name' => 'Too frequent',
            'pricingModel' => 'flat-rate',
            'priceAmount' => 10000,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 8,
            'numberOfLessons' => null,
            'durationInDays' => null,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]), server: ['CONTENT_TYPE' => 'application/json']);

        // Domain invariant violation — unhandled InvalidArgumentException → 500 until error handling is added.
        $this->assertGreaterThanOrEqual(400, $client->getResponse()->getStatusCode());
    }

    public function testDuplicateNameReturns500(): void
    {
        $client = self::createClient();

        $payload = json_encode([
            'name' => 'Duplicate name',
            'pricingModel' => 'flat-rate',
            'priceAmount' => 12000,
            'priceCurrency' => 'RSD',
            'weeklyFrequency' => 2,
            'numberOfLessons' => 10,
            'durationInDays' => 60,
            'installmentEveryN' => null,
            'installmentUnit' => null,
            'installmentAmount' => null,
            'notes' => null,
        ]);
        $headers = ['CONTENT_TYPE' => 'application/json'];

        $client->request('POST', '/api/packages', content: $payload, server: $headers);
        $this->assertSame(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());

        $client->request('POST', '/api/packages', content: $payload, server: $headers);
        // UNIQUE constraint violation — unhandled → 500 until error handling is added.
        $this->assertGreaterThanOrEqual(500, $client->getResponse()->getStatusCode());
    }

    public function testEmptyBodyReturns422(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/packages', content: '{}', server: ['CONTENT_TYPE' => 'application/json']);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }
}
