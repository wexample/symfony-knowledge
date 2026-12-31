<?php

namespace Wexample\SymfonyKnowledge\Entity;

use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Entity\Traits\HasBodyTrait;
use Wexample\SymfonyHelpers\Entity\Traits\LinkedToEntityTrait;
use Wexample\SymfonyKnowledge\Repository\KnowledgePageRepository;

/**
 * A page written on something the application holds, named by class and
 * identifier (`LinkedToEntityTrait`) rather than by relation: anything can have
 * its pages without a change to its table.
 *
 * Its body is markdown, its path — `usage/overview` — where it stands among the
 * others and what links lead to. A date nobody wrote down is null.
 *
 * Mapped only where the application asks for it (`wexample_symfony_knowledge.pages`).
 */
#[ORM\Entity(repositoryClass: KnowledgePageRepository::class)]
#[ORM\Table(name: 'knowledge_page')]
#[ORM\Index(columns: ['entity_type', 'entity_id', 'path'])]
class KnowledgePage extends AbstractEntity
{
    use HasBodyTrait;
    use LinkedToEntityTrait;

    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $path;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?DateTimeInterface $dateCreated = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?DateTimeInterface $dateUpdated = null;

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    /** What it is called, read off the last part of its path: `the-loop-of-a-run`, « The loop of a run ». */
    public function getTitle(): string
    {
        return ucfirst(str_replace(['-', '_'], ' ', basename($this->path)));
    }

    /** Whether its text opens on its title: whoever shows it then writes none above. */
    public function hasTitleInBody(): bool
    {
        $line = trim(strtok((string) $this->body, "\n"));

        return str_starts_with($line, '# ')
            || 0 === strcasecmp($line, '## '.$this->getTitle());
    }

    public function getDateCreated(): ?DateTimeInterface
    {
        return $this->dateCreated;
    }

    public function setDateCreated(?DateTimeInterface $dateCreated): static
    {
        $this->dateCreated = $dateCreated;

        return $this;
    }

    public function getDateUpdated(): ?DateTimeInterface
    {
        return $this->dateUpdated;
    }

    public function setDateUpdated(?DateTimeInterface $dateUpdated): static
    {
        $this->dateUpdated = $dateUpdated;

        return $this;
    }
}
