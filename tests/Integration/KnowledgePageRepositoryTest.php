<?php

namespace Wexample\SymfonyKnowledge\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Wexample\SymfonyKnowledge\Entity\KnowledgePage;
use Wexample\SymfonyKnowledge\Repository\KnowledgePageRepository;
use Wexample\SymfonyKnowledge\Tests\Fixtures\App\AppKernel;
use Wexample\SymfonyKnowledge\Tests\Fixtures\App\Entity\Project;

class KnowledgePageRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private KnowledgePageRepository $pages;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->pages = self::getContainer()->get('test.knowledge_page_repository');
    }

    public function testThePagesOfASubjectComeByPath(): void
    {
        $project = $this->project([
            'usage/overview' => 'First steps',
            'contributing/the-loop-of-a-run' => 'A turn',
        ]);
        $this->project(['usage/elsewhere' => 'Not here']);

        $pages = $this->pages->findBySubject($project);

        $this->assertSame(
            ['The loop of a run', 'Overview'],
            array_map(static fn (KnowledgePage $page): string => $page->getTitle(), $pages)
        );
        $this->assertCount(3, $this->pages->findBySubjectClass(Project::class));
    }

    public function testAPageIsFoundByItsPathUnderItsOwnSubjectOnly(): void
    {
        $project = $this->project(['usage/overview' => 'First steps']);
        $other = $this->project([]);

        $this->assertSame('First steps', $this->pages->findOneOfSubject($project, 'usage/overview')->getBody());
        $this->assertNull($this->pages->findOneOfSubject($project, 'usage/elsewhere'));
        $this->assertNull($this->pages->findOneOfSubject($other, 'usage/overview'));
    }

    public function testAPageSaysWhetherItsTextOpensOnItsTitle(): void
    {
        $page = $this->pages->createNewKnowledgePage('usage/first-steps', new Project());

        $this->assertFalse($page->hasTitleInBody());
        $this->assertFalse($page->setBody("## Install it\n\nText")->hasTitleInBody());
        $this->assertTrue($page->setBody("## First steps\n\nText")->hasTitleInBody());
        $this->assertTrue($page->setBody("# Another name\n\nText")->hasTitleInBody());
    }

    public function testASearchFindsThePagesHoldingEveryWord(): void
    {
        $project = $this->project([
            'usage/overview' => 'Build it at 100% of `cache_dir`',
            'usage/build' => 'Nothing more',
        ]);
        $this->project(['usage/other' => 'build']);

        $this->assertSame(['usage/build', 'usage/overview'], $this->pages->searchPathsOfSubject($project, 'BUILD'));
        $this->assertSame(['usage/overview'], $this->pages->searchPathsOfSubject($project, 'build  overview'));
        // What a pattern would read as a joker is a character like another.
        $this->assertSame(['usage/overview'], $this->pages->searchPathsOfSubject($project, '100%'));
        $this->assertSame([], $this->pages->searchPathsOfSubject($project, 'cache%dir'));
        $this->assertSame(['usage/overview'], $this->pages->searchPathsOfSubject($project, 'cache_dir'));
    }

    public function testAnApplicationKeepingNoPageHasNoTableForThem(): void
    {
        $this->assertContains('knowledge_page', $this->tables('test'));
        $this->assertNotContains('knowledge_page', $this->tables(AppKernel::ENVIRONMENT_NO_PAGES));
    }

    /**
     * @param array<string, string> $texts by path
     */
    private function project(array $texts): Project
    {
        $project = new Project();
        $this->entityManager->persist($project);

        foreach ($texts as $path => $text) {
            $this->entityManager->persist($this->pages->createNewKnowledgePage($path, $project)->setBody($text));
        }

        $this->entityManager->flush();

        return $project;
    }

    /**
     * @return list<string>
     */
    private function tables(string $environment): array
    {
        self::ensureKernelShutdown();
        self::bootKernel(['environment' => $environment]);

        return array_map(
            static fn ($metadata): string => $metadata->getTableName(),
            self::getContainer()->get('doctrine')->getManager()->getMetadataFactory()->getAllMetadata()
        );
    }
}
