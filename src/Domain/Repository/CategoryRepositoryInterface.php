<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Domain\Repository;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * @extends RepositoryInterface<Category>
 */
interface CategoryRepositoryInterface extends RepositoryInterface
{
    public function save(Category $category): void;

    public function remove(Category $category): void;

    public function findBySlug(Slug $slug, LocaleVO $locale): ?Category;

    /**
     * The original first, then its translations by language.
     *
     * @return list<Category>
     */
    public function versionsOf(CategoryId $original): array;

    /**
     * The versions of several categories at once, by original (as a string), each
     * ordered as versionsOf() orders them; an original that does not exist
     * is left out.
     *
     * @param list<CategoryId> $originals
     *
     * @return array<string, list<Category>>
     */
    public function versionsOfEach(array $originals): array;

    /**
     * In the order of the identifiers given; unknown ones are left out.
     *
     * @param list<CategoryId> $ids
     *
     * @return list<Category>
     */
    public function findByIds(array $ids): array;
}
