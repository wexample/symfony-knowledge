<?php

namespace Wexample\SymfonyKnowledge\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;
use Wexample\SymfonyKnowledge\Service\KnowledgeService;

/**
 * At each deployment: what the code writes of the application — its
 * markdown files, its pages' descriptions — gathered and kept where the
 * knowledge is served from (KnowledgeStoreInterface): what changed written
 * again, what is new added, what the code no longer writes taken away. The
 * application never reads its own sources when it runs: it reads what was
 * kept.
 */
#[AsCommand(
    name: 'knowledge:harvest',
    description: 'Gather the knowledge the code writes and keep it in the knowledge store: changed entries written again, new ones added, gone ones removed.',
)]
final class KnowledgeHarvestCommand extends Command
{
    public function __construct(
        private readonly KnowledgeService $knowledge,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'List what is harvested, keep nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $entries = $this->knowledge->harvest();

        if ($input->getOption('dry-run')) {
            $io->table(['Key', 'Group', 'Title'], array_map(static fn (KnowledgeEntry $entry): array => [$entry->key, $entry->group, $entry->title], $entries));
            $io->note(sprintf('%d entries harvested, none kept (dry run).', count($entries)));

            return Command::SUCCESS;
        }

        $store = $this->knowledge->getStore();

        if (! $store) {
            $io->error('No knowledge store: the application serves its sources as they are, nothing to keep.');

            return Command::FAILURE;
        }

        $kept = $store->keep($entries);

        foreach (['added', 'changed', 'removed'] as $what) {
            if ($kept[$what]) {
                $io->section(ucfirst($what));
                $io->listing($kept[$what]);
            }
        }

        $io->success(sprintf(
            '%d entries harvested: %d added, %d changed, %d removed, %d unchanged.',
            count($entries),
            count($kept['added']),
            count($kept['changed']),
            count($kept['removed']),
            $kept['unchanged'],
        ));

        return Command::SUCCESS;
    }
}
