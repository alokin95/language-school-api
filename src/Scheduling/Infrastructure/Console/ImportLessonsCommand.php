<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Console;

use App\Scheduling\Application\Command\ImportLessons\ImportLessons;
use App\Scheduling\Application\Command\ImportLessons\LessonRowCollection;
use App\Scheduling\Application\Port\LessonFileParser;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Shared\Domain\Collection\StringCollection;
use App\Student\Application\Command\ImportStudents\ImportStudents;
use App\Student\Application\Port\StudentFileParser;
use App\Student\Domain\Repository\StudentRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;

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
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
        parent::__construct();
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,
        #[Argument(description: 'Path to the file.')]
        string $filepath,
        #[Option(description: 'Parse and preview without persisting')]
        bool $dryRun = false,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        if (!file_exists($filepath)) {
            $io->error(sprintf('File not found: %s', $filepath));

            return Command::FAILURE;
        }

        if ($dryRun) {
            $io->note('Dry run — no data will be persisted.');
        }

        // Phase 1: students
        $io->info('Parsing Učenici sheet...');
        $studentNames = StringCollection::fromArray(
            iterator_to_array($this->studentParser->parse($filepath), preserve_keys: false),
        );
        $io->text(sprintf('Found %d student names.', count($studentNames)));

        $studentsBefore = $this->studentRepository->countAll();
        $this->handle(new ImportStudents($studentNames));
        $studentsCreated = $this->studentRepository->countAll() - $studentsBefore;

        // Phase 2: lessons
        $io->info('Parsing Časovi sheet...');
        $lessonRows = LessonRowCollection::fromArray(
            iterator_to_array($this->lessonParser->parse($filepath), preserve_keys: false),
        );
        $io->text(sprintf('Found %d lesson rows.', count($lessonRows)));

        if ($dryRun) {
            $this->handle(new ImportLessons($lessonRows, dryRun: true));
            $io->warning('Dry run complete — nothing was saved.');

            return Command::SUCCESS;
        }

        $lessonsBefore = $this->lessonRepository->countAll();
        $this->handle(new ImportLessons($lessonRows));
        $lessonsImported = $this->lessonRepository->countAll() - $lessonsBefore;

        $io->table(
            ['', 'Count'],
            [
                ['Students created', $studentsCreated],
                ['Lessons imported', $lessonsImported],
                ['Lessons skipped (duplicates / unresolved)', count($lessonRows) - $lessonsImported],
            ],
        );

        $io->success('Import complete.');

        return Command::SUCCESS;
    }
}
