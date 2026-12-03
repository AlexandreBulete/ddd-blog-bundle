<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindVersionsOfCategories;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * The versions of several categories at once, whatever their status, by original:
 * what a list of the back office shows of each one's other languages.
 *
 * @implements QueryInterface<array<string, list<Category>>>
 */
final readonly class FindVersionsOfCategoriesQuery implements QueryInterface
{
    /**
     * @param list<CategoryId> $originals
     */
    public function __construct(
        public array $originals,
    ) {}
}
