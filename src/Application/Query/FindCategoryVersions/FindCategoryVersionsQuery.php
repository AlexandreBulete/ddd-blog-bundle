<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindCategoryVersions;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * Every version of a category: the original first, then its translations.
 * Public: a category has no status of its own.
 *
 * @implements QueryInterface<list<Category>>
 */
#[PublicAccess]
final readonly class FindCategoryVersionsQuery implements QueryInterface
{
    public function __construct(
        public CategoryId $id,
    ) {}
}
