<?php

declare(strict_types=1);

namespace App\Tests\Package\Infrastructure\Doctrine;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Package\Infrastructure\Doctrine\DoctrinePackageRepository;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integration test — tests the Doctrine adapter (repository) against a real database.
 *
 * Integration test: tests one adapter in isolation — only the repository and the DB,
 * no HTTP layer, no command handler. The Symfony kernel is booted to obtain a real
 * EntityManager. Each test runs inside a transaction that is rolled back in tearDown()
 * to keep tests isolated from one another.
 * This class is an integration test because it verifies ORM mapping, custom Doctrine
 * types, and database behaviour — none of which can be verified without a real connection.
 *
 * Setup: bin/console doctrine:database:create --env=test
 *        bin/console doctrine:migrations:migrate --env=test --no-interaction
 */
class DoctrinePackageRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private DoctrinePackageRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        DomainEvent::setClock(new FixedClock());

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->repository = self::getContainer()->get(DoctrinePackageRepository::class);

        $this->em->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->em->rollback();
        self::ensureKernelShutdown();
        parent::tearDown();
    }

    public function testSaveAndFindByIdRoundTrip(): void
    {
        $package = $this->createPackage('Italian A1', 18000);
        $this->repository->save($package);
        $this->em->flush();
        $this->em->clear();

        $found = $this->repository->find((string) $package->packageId);

        $this->assertNotNull($found);
        $this->assertTrue($found->packageId->equals($package->packageId));
        $this->assertSame('Italian A1', $found->name);
        $this->assertSame(18000, $found->price->amount);
        $this->assertSame(Currency::RSD, $found->price->currency);
    }

    public function testPersistsPricingModelCorrectly(): void
    {
        $package = Package::create(
            new PackageId($this->repository->generateId()->value),
            'Per lesson package',
            PricingModel::PerLesson,
            new Money(1500, Currency::RSD),
            1,
            null,
            null,
            null,
            null,
        );
        $this->repository->save($package);
        $this->em->flush();
        $this->em->clear();

        $found = $this->repository->find((string) $package->packageId);

        $this->assertSame(PricingModel::PerLesson, $found->pricingModel);
    }

    public function testPersistsInstallmentPlanAsJson(): void
    {
        $installment = new InstallmentPlan(30, InstallmentUnit::Days, new Money(6000, Currency::RSD));
        $package = Package::create(
            new PackageId($this->repository->generateId()->value),
            'Monthly plan',
            PricingModel::FlatRate,
            new Money(18000, Currency::RSD),
            2,
            20,
            90,
            null,
            $installment,
        );
        $this->repository->save($package);
        $this->em->flush();
        $this->em->clear();

        $found = $this->repository->find((string) $package->packageId);

        $this->assertNotNull($found->installmentPlan);
        $this->assertTrue($found->installmentPlan->equals($installment));
        $this->assertSame(30, $found->installmentPlan->everyN);
        $this->assertSame(InstallmentUnit::Days, $found->installmentPlan->unit);
        $this->assertSame(6000, $found->installmentPlan->money->amount);
    }

    public function testPersistsNullInstallmentPlan(): void
    {
        $package = $this->createPackage('No installments', 12000);
        $this->repository->save($package);
        $this->em->flush();
        $this->em->clear();

        $found = $this->repository->find((string) $package->packageId);

        $this->assertNull($found->installmentPlan);
    }

    public function testPersistsNullNumberOfLessonsAndDuration(): void
    {
        $package = Package::create(
            new PackageId($this->repository->generateId()->value),
            'Open-ended',
            PricingModel::PerLesson,
            new Money(1500, Currency::RSD),
            1,
            null,
            null,
            null,
            null,
        );
        $this->repository->save($package);
        $this->em->flush();
        $this->em->clear();

        $found = $this->repository->find((string) $package->packageId);

        $this->assertNull($found->numberOfLessons);
        $this->assertNull($found->durationInDays);
    }

    public function testPersistsDescription(): void
    {
        $package = Package::create(
            new PackageId($this->repository->generateId()->value),
            'Described package',
            PricingModel::FlatRate,
            new Money(18000, Currency::RSD),
            2,
            20,
            90,
            'A detailed description here',
            null,
        );
        $this->repository->save($package);
        $this->em->flush();
        $this->em->clear();

        $found = $this->repository->find((string) $package->packageId);

        $this->assertSame('A detailed description here', $found->description);
    }

    public function testGenerateIdReturnsUniqueIds(): void
    {
        $id1 = $this->repository->generateId();
        $id2 = $this->repository->generateId();

        $this->assertFalse($id1->equals($id2));
    }

    public function testFindReturnsNullForNonexistentId(): void
    {
        $result = $this->repository->find('nonexistent-id-that-does-not-exist');

        $this->assertNull($result);
    }

    private function createPackage(string $name, int $price): Package
    {
        return Package::create(
            new PackageId($this->repository->generateId()->value),
            $name,
            PricingModel::FlatRate,
            new Money($price, Currency::RSD),
            2,
            20,
            90,
            null,
            null,
        );
    }
}
