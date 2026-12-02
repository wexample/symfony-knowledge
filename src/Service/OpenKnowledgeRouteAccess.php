<?php

namespace Wexample\SymfonyKnowledge\Service;

use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyKnowledge\Interface\KnowledgeRouteAccessInterface;

/** Every page may be opened: the default, until the application says otherwise. */
#[WorkerSafe('Holds nothing.')]
final readonly class OpenKnowledgeRouteAccess implements KnowledgeRouteAccessInterface
{
    public function canOpen(string $route): bool
    {
        return true;
    }
}
