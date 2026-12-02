<?php

namespace Wexample\SymfonyKnowledge\Helper;

use Symfony\Component\Yaml\Yaml;

/**
 * A knowledge file read: what it says of itself — its front matter, YAML
 * between two `---` lines at its top —, its title — the first heading, when
 * the front matter gives none —, and the markdown left.
 */
final class KnowledgeMarkdownHelper
{
    private const string FRONT_MATTER = '/\A---\R(.*?)\R---\R?/s';

    private const string HEADING = '/\A\s*#\s+(.+)\R?/';

    /**
     * @return array{meta: array<string, mixed>, title: ?string, body: string}
     *
     * @throws \Symfony\Component\Yaml\Exception\ParseException A front matter that is not YAML.
     */
    public static function parse(string $content): array
    {
        $meta = [];

        if (preg_match(self::FRONT_MATTER, $content, $matches)) {
            $parsed = Yaml::parse($matches[1]);
            $meta = is_array($parsed) ? $parsed : [];
            $content = substr($content, strlen($matches[0]));
        }

        $title = null;

        if (preg_match(self::HEADING, $content, $matches)) {
            $title = trim($matches[1]);
            $content = substr($content, strlen($matches[0]));
        }

        return ['meta' => $meta, 'title' => $title, 'body' => trim($content)];
    }

    /** Its first paragraph, as plain text: headings skipped, marks taken off. */
    public static function firstParagraph(string $markdown): string
    {
        foreach (preg_split('/\R\s*\R/', trim($markdown)) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);

            if ('' === $paragraph || str_starts_with($paragraph, '#') || str_starts_with($paragraph, '```')) {
                continue;
            }

            $text = preg_replace(['/\[([^\]]*)\]\([^)]*\)/', '/[*_`]+/', '/\s+/'], ['$1', '', ' '], $paragraph);

            return trim((string) $text);
        }

        return '';
    }
}
