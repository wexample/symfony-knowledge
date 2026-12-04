<?php

namespace Wexample\SymfonyKnowledge\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;
use Wexample\SymfonyKnowledge\Interface\KnowledgeRouteAccessInterface;
use Wexample\SymfonyKnowledge\Interface\KnowledgeSourceInterface;
use Wexample\SymfonyKnowledge\Interface\KnowledgeStoreInterface;

/**
 * What the application knows: all of it by group, an entry by its key, what
 * explains one page, what a search finds — of what the reader may open: an
 * entry explaining only pages they may not open is left out. Read again at
 * each call: what a reader may open is theirs.
 *
 * Written by the code (KnowledgeSourceInterface), every source together —
 * harvest() —; served from where it is kept once harvested
 * (KnowledgeStoreInterface, `knowledge:harvest`), the sources read in its
 * place when there is none, or while it holds nothing yet.
 *
 * Two entries of one key — two sources writing the same thing — keep the
 * first, the other said in the log.
 */
#[WorkerSafe('Holds the sources the container tags and the store; gathers their entries at each call.')]
final readonly class KnowledgeService
{
    /** @param iterable<KnowledgeSourceInterface> $sources */
    public function __construct(
        #[AutowireIterator(KnowledgeSourceInterface::TAG)]
        private iterable $sources,
        private KnowledgeRouteAccessInterface $routeAccess,
        private LoggerInterface $logger,
        private ?KnowledgeStoreInterface $store = null,
    ) {
    }

    public function getStore(): ?KnowledgeStoreInterface
    {
        return $this->store;
    }

    /**
     * Every entry the code writes, every source together, whoever reads:
     * what a store keeps.
     *
     * @return list<KnowledgeEntry>
     */
    public function harvest(): array
    {
        $entries = [];

        foreach ($this->sources as $source) {
            foreach ($source->entries() as $entry) {
                if (isset($entries[$entry->key])) {
                    $this->logger->warning(sprintf('Two knowledge entries are keyed "%s": the second, from %s, is left out.', $entry->key, $source::class));

                    continue;
                }

                $entries[$entry->key] = $entry;
            }
        }

        return self::sorted(array_values($entries));
    }

    /** @return list<KnowledgeEntry> Every entry the reader may open, by group, each group by its order then its title. */
    public function all(): array
    {
        $kept = $this->store?->entries();
        $entries = null !== $kept ? (is_array($kept) ? $kept : iterator_to_array($kept, false)) : $this->harvest();

        return self::sorted(array_values(array_filter(
            $entries,
            fn (KnowledgeEntry $entry): bool => ! $entry->routes || (bool) array_filter($entry->routes, $this->routeAccess->canOpen(...)),
        )));
    }

    /**
     * @param list<KnowledgeEntry> $entries
     *
     * @return list<KnowledgeEntry>
     */
    private static function sorted(array $entries): array
    {
        usort($entries, static fn (KnowledgeEntry $a, KnowledgeEntry $b): int => [$a->group, $a->order, mb_strtolower($a->title)] <=> [$b->group, $b->order, mb_strtolower($b->title)]);

        return $entries;
    }

    /** @return array<string, list<KnowledgeEntry>> */
    public function byGroup(): array
    {
        $groups = [];

        foreach ($this->all() as $entry) {
            $groups[$entry->group][] = $entry;
        }

        return $groups;
    }

    public function get(string $key): ?KnowledgeEntry
    {
        foreach ($this->all() as $entry) {
            if ($entry->key === $key) {
                return $entry;
            }
        }

        return null;
    }

    /** @return list<KnowledgeEntry> What explains a page, by its route: what is read first there. */
    public function forRoute(?string $route): array
    {
        if (null === $route || '' === $route) {
            return [];
        }

        return array_values(array_filter($this->all(), static fn (KnowledgeEntry $entry): bool => $entry->explains($route)));
    }

    /**
     * The entries holding one of the texts — the same thing in several
     * words —, those holding it in their title first, then in their summary,
     * then in their text.
     *
     * @param list<string> $queries
     *
     * @return list<KnowledgeEntry>
     */
    public function search(array $queries, int $limit = 20): array
    {
        $needles = array_values(array_filter(array_map(static fn (string $query): string => mb_strtolower(trim($query)), $queries)));

        if (! $needles) {
            return [];
        }

        $scored = [];

        foreach ($this->all() as $entry) {
            $score = max(array_map(static fn (string $needle): int => match (true) {
                str_contains(mb_strtolower($entry->title.' '.$entry->key), $needle) => 3,
                str_contains(mb_strtolower($entry->getSummary()), $needle) => 2,
                str_contains(mb_strtolower($entry->body), $needle) => 1,
                default => 0,
            }, $needles));

            if ($score > 0) {
                $scored[] = [$score, $entry];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b[0] <=> $a[0]);

        return array_slice(array_column($scored, 1), 0, $limit);
    }
}
