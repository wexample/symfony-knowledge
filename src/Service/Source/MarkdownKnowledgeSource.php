<?php

namespace Wexample\SymfonyKnowledge\Service\Source;

use Psr\Log\LoggerInterface;
use Symfony\Component\Finder\Finder;
use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;
use Wexample\SymfonyKnowledge\Helper\KnowledgeMarkdownHelper;
use Wexample\SymfonyKnowledge\Interface\KnowledgeRouteAccessInterface;
use Wexample\SymfonyKnowledge\Interface\KnowledgeSourceInterface;

/**
 * What the application writes of itself, a markdown file an entry, in the
 * directories it names (`wexample_symfony_knowledge.directories`):
 *
 *     knowledge/scenario/job.md
 *
 *     ---
 *     routes: [project_scenario_home_index]   # the pages it explains
 *     summary: A step's job: its slots, …    # else its first paragraph
 *     order: 1                                # among its group, else by title
 *     key: job                                # else its path: scenario/job
 *     ---
 *     # The job of a step                     # its title, else the file's name
 *     …
 *
 * The directory under the root is its group — `scenario` —, a file at the
 * root is in `general`. An entry explaining only pages the reader may not
 * open is left out. A file that cannot be read is left out too, and said in
 * the log: one mistake does not take the rest of the knowledge with it.
 */
#[WorkerSafe('Holds the directories the configuration names; reads the files at each call.')]
final readonly class MarkdownKnowledgeSource implements KnowledgeSourceInterface
{
    public const string GROUP_GENERAL = 'general';

    /**
     * @param list<string> $directories
     */
    public function __construct(
        private array $directories,
        private KnowledgeRouteAccessInterface $routeAccess,
        private LoggerInterface $logger,
    ) {
    }

    public function entries(): iterable
    {
        $directories = array_values(array_filter($this->directories, is_dir(...)));

        if (! $directories) {
            return;
        }

        foreach ((new Finder())->files()->in($directories)->name('*.md')->sortByName() as $file) {
            try {
                $entry = $this->entryOf($file->getRelativePathname(), $file->getContents());
            } catch (\Throwable $exception) {
                $this->logger->warning(sprintf('The knowledge file "%s" is left out: %s', $file->getPathname(), $exception->getMessage()));

                continue;
            }

            if ($entry->routes && ! array_filter($entry->routes, $this->routeAccess->canOpen(...))) {
                continue;
            }

            yield $entry;
        }
    }

    private function entryOf(string $path, string $content): KnowledgeEntry
    {
        $parsed = KnowledgeMarkdownHelper::parse($content);
        $meta = $parsed['meta'];
        $name = substr($path, 0, -strlen('.md'));
        $directory = dirname($path);

        return new KnowledgeEntry(
            key: self::stringOf($meta, 'key') ?? str_replace('\\', '/', $name),
            title: self::stringOf($meta, 'title') ?? $parsed['title'] ?? ucfirst(str_replace(['-', '_'], ' ', basename($name))),
            body: $parsed['body'],
            group: '.' === $directory ? self::GROUP_GENERAL : explode('/', str_replace('\\', '/', $directory))[0],
            routes: array_values(array_filter(array_map(strval(...), (array) ($meta['routes'] ?? [])))),
            summary: self::stringOf($meta, 'summary'),
            order: (int) ($meta['order'] ?? 0),
        );
    }

    /** @param array<string, mixed> $meta */
    private static function stringOf(array $meta, string $name): ?string
    {
        $value = $meta[$name] ?? null;

        return is_scalar($value) && '' !== trim((string) $value) ? trim((string) $value) : null;
    }
}
