<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Console;

use App\Scheduling\Application\Command\ImportLessons\LessonRowCollection;
use App\Scheduling\Application\Port\LessonFileParser;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Ulid;

use function count;
use function iterator_to_array;
use function sprintf;

#[AsCommand(
    name: 'parliamo:import-lessons',
    description: 'Stage historical lessons from the Evidencija časova Excel file into draft tables.',
)]
final class ImportLessonsCommand extends Command
{
    public function __construct(
        private readonly LessonFileParser $lessonParser,
        private readonly Connection $connection,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('filepath', InputArgument::REQUIRED, 'Path to the Excel file.')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Parse and preview without persisting.');
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $filepath = (string) $input->getArgument('filepath');
        $dryRun = (bool) $input->getOption('dry-run');

        if (!file_exists($filepath)) {
            $io->error(sprintf('File not found: %s', $filepath));

            return Command::FAILURE;
        }

        $io->info('Parsing Časovi sheet...');
        $rows = LessonRowCollection::fromArray(
            iterator_to_array($this->lessonParser->parse($filepath), preserve_keys: false),
        );
        $io->text(sprintf('Found %d lesson rows.', count($rows)));

        if ($dryRun) {
            $io->note('Dry run — no data will be persisted.');
            $this->printPreview($rows, $io);
            $io->warning('Dry run complete — nothing was saved.');

            return Command::SUCCESS;
        }

        ['drafts' => $draftsCreated, 'lessons' => $lessonsCreated, 'duplicates' => $duplicates]
            = $this->writeDrafts($rows);

        $io->table(
            ['', 'Count'],
            [
                ['Student drafts created', $draftsCreated],
                ['Lesson drafts created', $lessonsCreated],
                ['Lesson rows skipped (duplicates)', $duplicates],
            ],
        );
        $io->success('Staging complete. Run the Import Cleanup in the admin panel to resolve drafts.');

        return Command::SUCCESS;
    }

    /**
     * @return array{drafts: int, lessons: int, duplicates: int}
     *
     * @throws Exception
     */
    private function writeDrafts(LessonRowCollection $rows): array
    {
        $draftsCreated = 0;
        $lessonsCreated = 0;
        $duplicates = 0;

        /** @var array<string, string> $draftIdByName rawName → students_draft.id */
        $draftIdByName = [];

        /** @var array<string, int> $occurrenceCount "draftId-date" → highest occurrence seen this batch */
        $occurrenceCount = [];

        foreach ($rows as $row) {
            $draftId = $this->getOrCreateStudentDraftId($row->participantName, $draftIdByName, $draftsCreated);

            $dateStr = $row->date->format('Y-m-d');
            $key = $draftId . '-' . $dateStr;
            $occurrenceCount[$key] = ($occurrenceCount[$key] ?? 0) + 1;
            $occurrence = $occurrenceCount[$key];

            if ($this->lessonDraftExists($draftId, $dateStr, $occurrence)) {
                ++$duplicates;
                continue;
            }

            $this->connection->insert('lessons_draft', [
                'id'             => Ulid::generate(),
                'student_draft_id' => $draftId,
                'date'           => $dateStr,
                'time'           => null,
                'amount'         => $row->amountCents,
                'currency'       => 'RSD',
                'lesson_status'  => $row->status->value,
                'payment_status' => $row->paymentStatus->value,
                'status'         => 'pending',
            ]);

            ++$lessonsCreated;
        }

        return ['drafts' => $draftsCreated, 'lessons' => $lessonsCreated, 'duplicates' => $duplicates];
    }

    /**
     * Returns the students_draft.id for $rawName, creating the row if it does not exist.
     *
     * @param array<string, string> $cache in-memory map updated in place
     *
     * @throws Exception
     */
    private function getOrCreateStudentDraftId(string $rawName, array &$cache, int &$draftsCreated): string
    {
        if (isset($cache[$rawName])) {
            return $cache[$rawName];
        }

        $existing = $this->connection->fetchOne(
            'SELECT id FROM students_draft WHERE raw_name = ?',
            [$rawName],
        );

        if ($existing !== false) {
            $cache[$rawName] = (string) $existing;

            return $cache[$rawName];
        }

        $id = Ulid::generate();
        $this->connection->insert('students_draft', [
            'id'       => $id,
            'raw_name' => $rawName,
            'status'   => 'pending',
        ]);
        ++$draftsCreated;
        $cache[$rawName] = $id;

        return $id;
    }

    /**
     * @throws Exception
     */
    private function lessonDraftExists(string $studentDraftId, string $date, int $occurrence): bool
    {
        $count = 0;
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id FROM lessons_draft WHERE student_draft_id = ? AND date = ?',
            [$studentDraftId, $date],
        );
        foreach ($rows as $ignored) {
            ++$count;
            if ($count >= $occurrence) {
                return true;
            }
        }

        return false;
    }

    private function printPreview(LessonRowCollection $rows, SymfonyStyle $io): void
    {
        $names = [];
        foreach ($rows as $row) {
            $names[$row->participantName] = true;
        }

        $io->text(sprintf('Unique participant names: %d', count($names)));
        $io->text(sprintf('Total lesson rows: %d', count($rows)));

        $io->listing(array_keys($names));
    }
}
