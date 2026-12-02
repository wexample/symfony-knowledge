<?php

namespace Wexample\SymfonyKnowledge\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyKnowledge\Helper\KnowledgeMarkdownHelper;

class KnowledgeMarkdownHelperTest extends TestCase
{
    public function testAFileSaysItsFrontMatterItsTitleAndTheRest(): void
    {
        $parsed = KnowledgeMarkdownHelper::parse("---\nroutes: [a, b]\norder: 2\n---\n# The job\n\nIt starts at its start.\n");

        self::assertSame(['routes' => ['a', 'b'], 'order' => 2], $parsed['meta']);
        self::assertSame('The job', $parsed['title']);
        self::assertSame('It starts at its start.', $parsed['body']);
    }

    public function testAFileWithoutFrontMatterNorHeadingIsAllText(): void
    {
        $parsed = KnowledgeMarkdownHelper::parse("Just text.\n");

        self::assertSame([], $parsed['meta']);
        self::assertNull($parsed['title']);
        self::assertSame('Just text.', $parsed['body']);
    }

    public function testTheFirstParagraphIsPlainTextHeadingsAndCodeSkipped(): void
    {
        self::assertSame(
            'A job starts at its start and ends at its end.',
            KnowledgeMarkdownHelper::firstParagraph("## Shape\n\n```\ncode\n```\n\nA **job** starts at its [start](#start) and ends at its `end`.\n\nMore.")
        );
    }
}
