<?php

namespace Wexample\SymfonyKnowledge\Service\Source;

use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;
use Wexample\SymfonyHelpers\Attribute\RouteDescription;
use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyKnowledge\Class\KnowledgeEntry;
use Wexample\SymfonyKnowledge\Interface\KnowledgeRouteAccessInterface;
use Wexample\SymfonyKnowledge\Interface\KnowledgeSourceInterface;

/**
 * The pages, as their controllers describe them (`#[RouteDescription]`):
 * an entry each, explaining its page, grouped by the first part of its
 * address, titled by the start of its description — up to its colon —,
 * summed up by the rest.
 * A page needing a record — `/models/{id}/` — is explained and leads
 * nowhere; one the reader may not open is left out.
 */
#[WorkerSafe('Holds nothing: reads the router and the access rules at each call.')]
final readonly class RouteDescriptionKnowledgeSource implements KnowledgeSourceInterface
{
    public const string KEY_PREFIX = 'page:';

    public const string GROUP_HOME = 'home';

    public function __construct(
        private RouterInterface $router,
        private KnowledgeRouteAccessInterface $routeAccess,
    ) {
    }

    public function entries(): iterable
    {
        foreach ($this->router->getRouteCollection()->all() as $name => $route) {
            if (! $this->isPage($route) || null === ($description = $this->descriptionOf($route))) {
                continue;
            }

            if (! $this->routeAccess->canOpen($name)) {
                continue;
            }

            $needsRecord = (bool) array_diff(
                $route->compile()->getPathVariables(),
                [...array_keys($route->getDefaults()), '_locale'],
            );

            // Titled by the start of its description, up to its colon; what
            // follows is its summary — none when the title says it all.
            [$title, $rest] = array_pad(explode(':', $description, 2), 2, '');

            yield new KnowledgeEntry(
                key: self::KEY_PREFIX.$name,
                title: rtrim(trim($title), '.'),
                body: $description,
                summary: trim($rest),
                group: $this->groupOf($route),
                routes: [$name],
                url: $needsRecord ? null : $this->urlOf($name),
            );
        }
    }

    private function urlOf(string $name): ?string
    {
        try {
            return $this->router->generate($name);
        } catch (\Throwable) {
            return null;
        }
    }

    private function isPage(Route $route): bool
    {
        $path = $route->getPath();

        return ([] === $route->getMethods() || in_array('GET', $route->getMethods(), true))
            && ! str_starts_with($path, '/_')
            && ! str_starts_with($path, '/api/')
            && '/api' !== $path;
    }

    private function descriptionOf(Route $route): ?string
    {
        $controller = $route->getDefault('_controller');

        if (! is_string($controller) || ! str_contains($controller, '::')) {
            return null;
        }

        [$class, $method] = explode('::', $controller, 2);

        if (! class_exists($class) || ! method_exists($class, $method)) {
            return null;
        }

        $attribute = (new \ReflectionMethod($class, $method))->getAttributes(RouteDescription::class)[0] ?? null;

        return $attribute?->newInstance()->description;
    }

    /** The first part of its address — `projects`, `models` —, the home its own. */
    private function groupOf(Route $route): string
    {
        $first = explode('/', trim($route->getPath(), '/'))[0] ?? '';

        return '' === $first || str_starts_with($first, '{') ? self::GROUP_HOME : $first;
    }
}
