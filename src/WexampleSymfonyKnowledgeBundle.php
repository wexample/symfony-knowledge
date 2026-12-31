<?php

namespace Wexample\SymfonyKnowledge;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\Class\AbstractBundle;
use Wexample\SymfonyKnowledge\DependencyInjection\Compiler\KnowledgePageMappingPass;

/**
 * What an application knows of itself, as entries anyone may read: a person
 * in a panel (symfony-knowledge-ds), an agent through a tool (symfony-ai,
 * `read_knowledge`). Gathered from sources (KnowledgeSourceInterface): the
 * pages' own descriptions (`#[RouteDescription]`), the application's
 * markdown files, whatever else a bundle adds.
 */
class WexampleSymfonyKnowledgeBundle extends AbstractBundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new KnowledgePageMappingPass());
    }
}
