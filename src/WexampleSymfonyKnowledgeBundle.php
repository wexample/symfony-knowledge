<?php

namespace Wexample\SymfonyKnowledge;

use Wexample\SymfonyHelpers\Class\AbstractBundle;

/**
 * What an application knows of itself, as entries anyone may read: a person
 * in a panel (symfony-knowledge-ds), an agent through a tool (symfony-ai,
 * `read_knowledge`). Gathered from sources (KnowledgeSourceInterface): the
 * pages' own descriptions (`#[RouteDescription]`), the application's
 * markdown files, whatever else a bundle adds.
 */
class WexampleSymfonyKnowledgeBundle extends AbstractBundle
{
}
