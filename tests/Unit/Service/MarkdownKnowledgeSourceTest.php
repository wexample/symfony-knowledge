<?php

namespace Wexample\SymfonyKnowledge\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;
use Wexample\SymfonyKnowledge\Interface\KnowledgeRouteAccessInterface;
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
        $entries = $this->entries(new OpenKnowledgeRouteAccess());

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

        self::assertSame(['about', 'slot'], array_keys($this->entries($closed)));
    }

    public function testTheServiceFindsByRouteByKeyAndBySearchTitleFirst(): void
    {
        $service = new KnowledgeService([new MarkdownKnowledgeSource([$this->root], new OpenKnowledgeRouteAccess(), new NullLogger())], new NullLogger());

        self::assertSame(['scenario/job'], array_map(static fn (KnowledgeEntry $entry): string => $entry->key, $service->forRoute('scenario_edit')));
        self::assertSame('A slot', $service->get('slot')?->title);
        self::assertSame(['slot', 'scenario/job'], array_map(static fn (KnowledgeEntry $entry): string => $entry->key, $service->search(['slot', 'starts'])));
    }

    /** @return array<string, KnowledgeEntry> */
    private function entries(KnowledgeRouteAccessInterface $access): array
    {
        $entries = [];
        foreach ((new MarkdownKnowledgeSource([$this->root, $this->root.'/missing'], $access, new NullLogger()))->entries() as $entry) {
            $entries[$entry->key] = $entry;
        }
        ksort($entries);

        return $entries;
    }
}
