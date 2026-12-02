# The knowledge base

What an application knows of itself, as entries read by people — the dock's panel, symfony-knowledge-ds — and by agents — `read_knowledge`, symfony-ai. One source of text for both, in english.

## An entry

`KnowledgeEntry`: a `key`, a `title`, a markdown `body`, a `group`, the `routes` of the pages it explains, the `url` it leads to when it is a page the reader may open, a `summary` — its first paragraph when it gives none — and an `order` in its group. `toArray(false)` is a line of a list: everything but the body.

## Sources

A service implementing `KnowledgeSourceInterface` is a source, whichever bundle ships it (autoconfigured, tag `wexample_symfony_knowledge.source`). Two come with the package:

- `RouteDescriptionKnowledgeSource`: each page described by `#[RouteDescription]` (symfony-helpers) is an entry keyed `page:<route>`, explaining its page, grouped by the first part of its address. A page needing a record leads nowhere (`url` null).
- `MarkdownKnowledgeSource`: a markdown file an entry, in the directories of `wexample_symfony_knowledge.directories` (`%kernel.project_dir%/knowledge` by default). Its directory under the root is its group (`general` at the root), its path its key unless its front matter says one; the front matter gives `routes`, `summary`, `order`, `title` — else its first heading. A file that cannot be read is left out and said in the log.

```markdown
---
routes: [project_scenario_home_index]
order: 1
---
# The job of a step

A scenario is made of steps…
```

`KnowledgeService` puts them together: `all()`, `byGroup()`, `get($key)`, `forRoute($route)` — what a reader on that page is shown first —, `search($queries)` — title first, then summary, then text. Two entries of one key keep the first, the second said in the log.

## Who may read what

An entry leads to a page only when the reader may open it, and a markdown entry explaining only pages they may not open is left out: `KnowledgeRouteAccessInterface` decides, every page by default (`OpenKnowledgeRouteAccess`). symfony-knowledge-ds replaces it with the design system's rules (`RouteAccessService`): register it after this bundle.
