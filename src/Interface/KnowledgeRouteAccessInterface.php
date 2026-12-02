<?php

namespace Wexample\SymfonyKnowledge\Interface;

/**
 * Whether the reader may open a page: an entry leads to it only then, and a
 * page they may not open is not explained to them. Every page by default
 * (OpenKnowledgeRouteAccess); an application knowing its rules — a design
 * system drawing its menus by them — says better.
 */
interface KnowledgeRouteAccessInterface
{
    public function canOpen(string $route): bool;
}
