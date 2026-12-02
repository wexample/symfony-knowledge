<?php

namespace Wexample\SymfonyKnowledge\Class;

use Wexample\SymfonyKnowledge\Helper\KnowledgeMarkdownHelper;

/**
 * One piece of what the application knows: what it is about (`title`), what
 * it says (`body`, markdown), the group it is read in, the pages it explains
 * — what a reader on one of them is shown first —, and the page it leads to,
 * when it is one a reader may open (`url`).
 *
 * Written in english: read by people and agents alike, like the pages'
 * descriptions it gathers.
 */
final readonly class KnowledgeEntry
{
    /**
     * @param list<string> $routes The pages it explains, by route name.
     */
    public function __construct(
        public string $key,
        public string $title,
        public string $body,
        public string $group,
        public array $routes = [],
        public ?string $url = null,
        public ?string $summary = null,
        public int $order = 0,
    ) {
    }

    /** What a list of entries shows of it: its own summary, else its first paragraph. */
    public function getSummary(): string
    {
        return $this->summary ?? KnowledgeMarkdownHelper::firstParagraph($this->body);
    }

    public function explains(string $route): bool
    {
        return in_array($route, $this->routes, true);
    }

    /**
     * As it travels — to a page, to an agent —, whole or as a line of a list.
     *
     * @return array{key: string, title: string, summary: string, group: string, url: ?string, body?: string}
     */
    public function toArray(bool $whole = true): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'summary' => $this->getSummary(),
            'group' => $this->group,
            'url' => $this->url,
            ...($whole ? ['body' => $this->body] : []),
        ];
    }
}
