<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Doctrine;

use App\Shared\Infrastructure\Doctrine\DoctrineTransactionManager;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DoctrineTransactionManagerTest extends TestCase
{
    private function makeManager(?Connection $connection = null, ?EntityManagerInterface $em = null): DoctrineTransactionManager
    {
        $connection ??= $this->createStub(Connection::class);
        $em ??= $this->createStub(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);

        return new DoctrineTransactionManager($em);
    }

    public function testBeginsFlushesAndCommitsOnSuccess(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->once())->method('commit');
        $connection->expects($this->never())->method('rollBack');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);
        $em->expects($this->once())->method('flush');
        $em->expects($this->never())->method('clear');

        $called = false;
        (new DoctrineTransactionManager($em))->run(function () use (&$called): void {
            $called = true;
        });

        $this->assertTrue($called);
    }

    public function testRollsBackClearsAndRethrowsOnException(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('beginTransaction');
        $connection->expects($this->never())->method('commit');
        $connection->expects($this->once())->method('rollBack');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);
        $em->expects($this->never())->method('flush');
        $em->expects($this->once())->method('clear');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('something broke');

        (new DoctrineTransactionManager($em))->run(function (): void {
            throw new RuntimeException('something broke');
        });
    }

    public function testOperationIsExecuted(): void
    {
        $result = null;
        $this->makeManager()->run(function () use (&$result): void {
            $result = 42;
        });

        $this->assertSame(42, $result);
    }
}
