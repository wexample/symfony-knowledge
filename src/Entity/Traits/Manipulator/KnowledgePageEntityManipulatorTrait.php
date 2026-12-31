<?php

namespace Wexample\SymfonyKnowledge\Entity\Traits\Manipulator;

use Wexample\SymfonyHelpers\Entity\Traits\Manipulator\EntityManipulatorTrait;
use Wexample\SymfonyKnowledge\Entity\KnowledgePage;

trait KnowledgePageEntityManipulatorTrait
{
    use EntityManipulatorTrait;

    public static function getEntityClassName(): string
    {
        return KnowledgePage::class;
    }
}
