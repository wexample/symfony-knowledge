<?php

namespace Wexample\SymfonyKnowledge\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyKnowledge\DependencyInjection\WexampleSymfonyKnowledgeExtension;

/**
 * Leaves the pages out of the Doctrine mapping of an application that keeps
 * none: it reads its knowledge from files, and has no use for a table.
 */
class KnowledgePageMappingPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->getParameter(WexampleSymfonyKnowledgeExtension::PARAMETER_PAGES)) {
            return;
        }

        foreach ($container->getDefinitions() as $id => $definition) {
            if (str_ends_with($id, '_attribute_metadata_driver')) {
                $definition->addMethodCall('addExcludePaths', [[dirname(__DIR__, 2).'/Entity']]);
            }
        }
    }
}
