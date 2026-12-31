<?php

namespace Wexample\SymfonyKnowledge\Repository;

use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Wexample\SymfonyHelpers\Entity\Interfaces\AbstractEntityInterface;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyKnowledge\Entity\KnowledgePage;
use Wexample\SymfonyKnowledge\Entity\Traits\Manipulator\KnowledgePageEntityManipulatorTrait;

/**
 * The pages of what they are written on, whatever its class.
 *
 * @method KnowledgePage|null find($id, $lockMode = null, $lockVersion = null)
 */
class KnowledgePageRepository extends AbstractRepository
{
    use KnowledgePageEntityManipulatorTrait;

    public function createNewKnowledgePage(
        string $path,
        AbstractEntityInterface $subject
    ): KnowledgePage {
        return (new KnowledgePage())
            ->setPath($path)
            ->setLinkedEntity($subject);
    }

    /**
     * @return list<KnowledgePage> by path, those of a folder together
     */
    public function findBySubject(AbstractEntityInterface $subject): array
    {
        return $this->createSubjectQueryBuilder($subject)
            ->getQuery()
            ->getResult();
    }

    public function findOneOfSubject(
        AbstractEntityInterface $subject,
        string $path
    ): ?KnowledgePage {
        return $this->createSubjectQueryBuilder($subject)
            ->andWhere('page.path = :path')
            ->setParameter('path', $path)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * The pages holding every word of $query, in their path or their text.
     *
     * @return list<string> their paths
     */
    public function searchPathsOfSubject(
        AbstractEntityInterface $subject,
        string $query
    ): array {
        $builder = $this->createSubjectQueryBuilder($subject)->select('page.path');

        foreach (preg_split('/\s+/', mb_strtolower($query), flags: PREG_SPLIT_NO_EMPTY) as $index => $word) {
            $builder
                ->andWhere("(LOWER(page.path) LIKE :word$index ESCAPE '!' OR LOWER(page.body) LIKE :word$index ESCAPE '!')")
                ->setParameter("word$index", '%'.preg_replace('/[!%_]/', '!$0', $word).'%');
        }

        return $builder->getQuery()->getSingleColumnResult();
    }

    /**
     * @param class-string $class
     *
     * @return list<KnowledgePage> those of every subject of that class
     */
    public function findBySubjectClass(string $class): array
    {
        return $this->findBy(['entityType' => $class]);
    }

    private function createSubjectQueryBuilder(AbstractEntityInterface $subject): QueryBuilder
    {
        return $this->createQueryBuilder('page')
            ->where('page.entityType = :type')
            ->andWhere('page.entityId = :id')
            // The class it is mapped as: a proxy's, the one it stands for.
            ->setParameter('type', $this->getEntityManager()->getClassMetadata($subject::class)->getName())
            ->setParameter('id', $subject->getId(), UuidType::NAME)
            ->orderBy('page.path', 'ASC');
    }
}
