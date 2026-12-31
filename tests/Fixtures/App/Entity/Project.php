<?php

namespace Wexample\SymfonyKnowledge\Tests\Fixtures\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;

/**
 * Something the application holds, with pages written on it.
 */
#[ORM\Entity]
class Project extends AbstractEntity
{
}
