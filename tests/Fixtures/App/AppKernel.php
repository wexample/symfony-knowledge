<?php

namespace Wexample\SymfonyKnowledge\Tests\Fixtures\App;

use Wexample\SymfonyKnowledge\WexampleSymfonyKnowledgeBundle;
use Wexample\SymfonyTesting\Tests\Fixtures\AbstractFixtureKernel;

/**
 * An application keeping pages; `no_pages`, one that keeps none.
 */
class AppKernel extends AbstractFixtureKernel
{
    final public const string ENVIRONMENT_NO_PAGES = 'no_pages';

    protected function getFixtureDir(): string
    {
        return __DIR__;
    }

    protected function getExtraBundles(): iterable
    {
        return [
            new WexampleSymfonyKnowledgeBundle(),
        ];
    }

    protected function getConfigFiles(): array
    {
        return self::ENVIRONMENT_NO_PAGES === $this->environment
            ? [__DIR__.'/config/config.yaml']
            : [__DIR__.'/config/config.yaml', __DIR__.'/config/pages.yaml'];
    }
}
