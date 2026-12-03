<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindCategoryVersions;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;

#[AsQueryHandler]
final readonly class FindCategoryVersionsHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    /**
     * @return list<Category>
     */
    public function __invoke(FindCategoryVersionsQuery $query): array
    {
        $category = $this->categories->findById($query->id)
            ?? throw new EntityNotFoundException(Category::class, $query->id);

        return $this->categories->versionsOf($category->originalId());
    }
}
