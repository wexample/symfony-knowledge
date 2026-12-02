<?php

namespace Wexample\SymfonyKnowledge\Interface;

use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;

/**
 * Where knowledge comes from: the pages' own descriptions, the application's
 * markdown files, records a bundle keeps. Each source says what it knows;
 * KnowledgeService puts them together. A service implementing it is found
 * by its tag, whichever bundle ships it.
 */
interface KnowledgeSourceInterface
{
    public const string TAG = 'wexample_symfony_knowledge.source';

    /** @return iterable<KnowledgeEntry> What it knows, of what the reader may open. */
    public function entries(): iterable;
}
