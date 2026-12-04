<?php

namespace Wexample\SymfonyKnowledge\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;
use Wexample\SymfonyKnowledge\Interface\KnowledgeRouteAccessInterface;
use Wexample\SymfonyKnowledge\Interface\KnowledgeStoreInterface;
use Wexample\SymfonyKnowledge\Service\KnowledgeService;
use Wexample\SymfonyKnowledge\Service\OpenKnowledgeRouteAccess;
use Wexample\SymfonyKnowledge\Service\Source\MarkdownKnowledgeSource;

/**
 * The application's own knowledge, a markdown file an entry: grouped by its
 * directory, keyed by its path unless it says otherwise, explaining the
 * pages it names; a file that cannot be read is left out, not the rest.
 */
class MarkdownKnowledgeSourceTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/knowledge-test-'.uniqid();
        mkdir($this->root.'/scenario', 0777, true);
        file_put_contents($this->root.'/scenario/job.md', "---\nroutes: [scenario_edit]\norder: 1\n---\n# The job of a step\n\nA job starts at its start.\n");
        file_put_contents($this->root.'/scenario/slot.md', "---\nkey: slot\nsummary: What a slot runs.\n---\n# A slot\n\nText.\n");
        file_put_contents($this->root.'/about.md', "Plain words.\n");
        file_put_contents($this->root.'/scenario/broken.md', "---\nroutes: [unclosed\n---\nText.\n");
    }

    protected function tearDown(): void
    {
        foreach (['scenario/job.md', 'scenario/slot.md', 'scenario/broken.md', 'about.md'] as $file) {
            @unlink($this->root.'/'.$file);
        }
        @rmdir($this->root.'/scenario');
        @rmdir($this->root);
    }

    public function testEachFileIsAnEntryOfItsDirectory(): void
    {
        $entries = $this->entries();

        self::assertSame(['about', 'scenario/job', 'slot'], array_keys($entries));
        self::assertSame('general', $entries['about']->group);
        self::assertSame('About', $entries['about']->title);
        self::assertSame('scenario', $entries['scenario/job']->group);
        self::assertSame('The job of a step', $entries['scenario/job']->title);
        self::assertSame(['scenario_edit'], $entries['scenario/job']->routes);
        self::assertSame('A job starts at its start.', $entries['scenario/job']->getSummary());
        self::assertSame('What a slot runs.', $entries['slot']->getSummary());
    }

    public function testAnEntryExplainingOnlyPagesTheReaderMayNotOpenIsLeftOut(): void
    {
        $closed = new class () implements KnowledgeRouteAccessInterface {
            public function canOpen(string $route): bool
            {
                return false;
            }
        };

        $service = new KnowledgeService([$this->source()], $closed, new NullLogger());

        self::assertSame(['about', 'slot'], array_map(static fn (KnowledgeEntry $entry): string => $entry->key, $service->all()));
        // Harvested whoever reads: a store keeps them all.
        self::assertCount(3, $service->harvest());
    }

    public function testAStoreHoldingEntriesServesThemInPlaceOfTheSources(): void
    {
        $store = new class () implements KnowledgeStoreInterface {
            /** @var list<KnowledgeEntry>|null */
            public ?array $held = null;

            public function entries(): ?iterable
            {
                return $this->held;
            }

            public function keep(array $entries): array
            {
                $this->held = array_map(static fn (KnowledgeEntry $entry): KnowledgeEntry => KnowledgeEntry::fromRecord($entry->toRecord()), $entries);

                return ['added' => [], 'changed' => [], 'removed' => [], 'unchanged' => 0];
            }
        };
        $service = new KnowledgeService([$this->source()], new OpenKnowledgeRouteAccess(), new NullLogger(), $store);

        // Empty: the sources, as they are.
        self::assertCount(3, $service->all());

        $store->keep([new KnowledgeEntry(key: 'kept', title: 'Kept', body: 'From the store.', group: 'general', routes: ['scenario_edit'], order: 2)]);

        self::assertSame(['kept'], array_map(static fn (KnowledgeEntry $entry): string => $entry->key, $service->all()));
        self::assertSame(['scenario_edit'], $service->get('kept')?->routes);
        self::assertSame(2, $service->get('kept')?->order);
    }

    public function testTheServiceFindsByRouteByKeyAndBySearchTitleFirst(): void
    {
        $service = new KnowledgeService([$this->source()], new OpenKnowledgeRouteAccess(), new NullLogger());

        self::assertSame(['scenario/job'], array_map(static fn (KnowledgeEntry $entry): string => $entry->key, $service->forRoute('scenario_edit')));
        self::assertSame('A slot', $service->get('slot')?->title);
        self::assertSame(['slot', 'scenario/job'], array_map(static fn (KnowledgeEntry $entry): string => $entry->key, $service->search(['slot', 'starts'])));
    }

    private function source(): MarkdownKnowledgeSource
    {
        return new MarkdownKnowledgeSource([$this->root, $this->root.'/missing'], new NullLogger());
    }

    /** @return array<string, KnowledgeEntry> */
    private function entries(): array
    {
        $entries = [];
        foreach ($this->source()->entries() as $entry) {
            $entries[$entry->key] = $entry;
        }
        ksort($entries);

        return $entries;
    }
}
