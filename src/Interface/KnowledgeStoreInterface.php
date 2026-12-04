<?php

namespace Wexample\SymfonyKnowledge\Interface;

use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;

/**
 * Where the knowledge is kept once harvested, and served from: the code
 * writes it (KnowledgeSourceInterface), a command gathers it at each
 * deployment and hands it here (`knowledge:harvest`), the readers read it
 * here — an application keeping it where it searches it, a pipeline of its
 * own, say. Optional: without one, or while it holds nothing yet, the
 * sources are read at each call.
 */
interface KnowledgeStoreInterface
{
    /**
     * What it holds, every entry, whoever reads — what the reader may open is
     * chosen by KnowledgeService —; none (`null`) while nothing was kept.
     *
     * @return iterable<KnowledgeEntry>|null
     */
    public function entries(): ?iterable;

    /**
     * The entries harvested, kept in place of what it held: an entry of a
     * key it holds written again when it changed, one it lacks added, one
     * no longer harvested taken away. Says what it did, key by key.
     *
     * @param list<KnowledgeEntry> $entries
     *
     * @return array{added: list<string>, changed: list<string>, removed: list<string>, unchanged: int}
     */
    public function keep(array $entries): array;
}
