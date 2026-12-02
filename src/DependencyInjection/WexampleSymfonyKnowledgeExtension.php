<?php

namespace Wexample\SymfonyKnowledge\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyKnowledge\Interface\KnowledgeSourceInterface;

class WexampleSymfonyKnowledgeExtension extends AbstractWexampleSymfonyExtension
{
    final public const string PARAMETER_DIRECTORIES = 'wexample_symfony_knowledge.directories';

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->setParameter(self::PARAMETER_DIRECTORIES, $config['directories']);

        // A service saying what it knows is a source, whichever bundle ships
        // it: the service gathering them finds it by its tag.
        $container->registerForAutoconfiguration(KnowledgeSourceInterface::class)
            ->addTag(KnowledgeSourceInterface::TAG);

        $this->loadConfig(
            __DIR__,
            $container
        );
    }
}
