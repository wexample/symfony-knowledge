<?php

namespace Wexample\SymfonyKnowledge\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_knowledge');

        $treeBuilder->getRootNode()
            ->children()
                // Where the application writes its knowledge, a markdown file
                // an entry (MarkdownKnowledgeSource). A directory missing is
                // none: an application with nothing written yet.
                ->arrayNode('directories')
                    ->scalarPrototype()->end()
                    ->defaultValue(['%kernel.project_dir%/knowledge'])
                ->end()
                // Whether it keeps pages in its database (KnowledgePage): the
                // table is mapped then, and only then.
                ->booleanNode('pages')->defaultFalse()->end()
            ->end();

        return $treeBuilder;
    }
}
