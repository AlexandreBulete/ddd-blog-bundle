<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindVersionsOfCategories;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindVersionsOfCategoriesHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    /**
     * @return array<string, list<Category>>
     */
    public function __invoke(FindVersionsOfCategoriesQuery $query): array
    {
        return $this->categories->versionsOfEach($query->originals);
    }
}
