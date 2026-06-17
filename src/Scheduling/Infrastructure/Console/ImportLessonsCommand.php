<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Console;

use App\Scheduling\Application\Command\ImportLessons\ImportLessons;
use App\Scheduling\Application\Command\ImportLessons\LessonRowCollection;
use App\Scheduling\Application\Port\LessonFileParser;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Shared\Application\Port\TransactionManager;
use App\Shared\Domain\Collection\StringCollection;
use App\Student\Application\Command\ImportStudents\ImportStudents;
use App\Student\Application\Port\StudentFileParser;
use App\Student\Domain\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

use function count;
use function iterator_to_array;
use function sprintf;

#[AsCommand(
    name: 'parliamo:import-lessons',
    description: 'Import historical lessons from the Evidencija časova Excel file.',
)]
final class ImportLessonsCommand extends Command
{
    use HandleTrait;

    public function __construct(
        private readonly StudentFileParser $studentParser,
        private readonly LessonFileParser $lessonParser,
        private readonly StudentRepository $studentRepository,
        private readonly LessonRepository $lessonRepository,
        private readonly TransactionManager $transactionManager,
        private readonly EntityManagerInterface $entityManager,
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,
        #[Argument(description: 'Path to the Excel file.')]
        string $filepath,
        #[Option(description: 'Parse and preview without persisting.')]
        bool $dryRun = false,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        if (!file_exists($filepath)) {
            $io->error(sprintf('File not found: %s', $filepath));

            return Command::FAILURE;
        }

        $studentNames = $this->parseStudents($filepath, $io);
        $lessonRows = $this->parseLessons($filepath, $io);

        if ($dryRun) {
            return $this->runDryRun($studentNames, $lessonRows, $io);
        }

        return $this->runImport($studentNames, $lessonRows, $io);
    }

    private function parseStudents(string $filepath, SymfonyStyle $io): StringCollection
    {
        $io->info('Parsing Učenici sheet...');
        $names = StringCollection::fromArray(
            iterator_to_array($this->studentParser->parse($filepath), preserve_keys: false),
        );
        $io->text(sprintf('Found %d student names.', count($names)));

        return $names;
    }

    private function parseLessons(string $filepath, SymfonyStyle $io): LessonRowCollection
    {
        $io->info('Parsing Časovi sheet...');
        $rows = LessonRowCollection::fromArray(
            iterator_to_array($this->lessonParser->parse($filepath), preserve_keys: false),
        );
        $io->text(sprintf('Found %d lesson rows.', count($rows)));

        return $rows;
    }

    private function runDryRun(StringCollection $studentNames, LessonRowCollection $lessonRows, SymfonyStyle $io): int
    {
        $io->note('Dry run — no data will be persisted.');
        $this->handle(new ImportStudents($studentNames));
        $this->handle(new ImportLessons($lessonRows, dryRun: true));
        $io->warning('Dry run complete — nothing was saved.');

        return Command::SUCCESS;
    }

    private function runImport(StringCollection $studentNames, LessonRowCollection $lessonRows, SymfonyStyle $io): int
    {
        $studentsBefore = $this->studentRepository->countAll();
        $lessonsBefore = $this->lessonRepository->countAll();

        try {
            $this->transactionManager->run(function () use ($studentNames, $lessonRows): void {
                $this->handle(new ImportStudents($studentNames));
                // Flush students so DoctrineParticipantImportResolver can find them by name
                // in phase 2. Still within the outer transaction — no commit yet.
                $this->entityManager->flush();
                $this->handle(new ImportLessons($lessonRows));
            });
        } catch (Throwable $e) {
            $io->error(sprintf('Import failed and was rolled back: %s', $e->getMessage()));

            return Command::FAILURE;
        }

        $this->printResults(
            studentsCreated: $this->studentRepository->countAll() - $studentsBefore,
            lessonsImported: $this->lessonRepository->countAll() - $lessonsBefore,
            totalRows: count($lessonRows),
            io: $io,
        );

        return Command::SUCCESS;
    }

    private function printResults(int $studentsCreated, int $lessonsImported, int $totalRows, SymfonyStyle $io): void
    {
        $io->table(
            ['', 'Count'],
            [
                ['Students created', $studentsCreated],
                ['Lessons imported', $lessonsImported],
                ['Lessons skipped (duplicates / unresolved)', $totalRows - $lessonsImported],
            ],
        );

        $io->success('Import complete.');
    }
}
