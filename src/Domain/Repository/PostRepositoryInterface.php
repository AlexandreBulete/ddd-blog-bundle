<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Domain\Repository;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\TagId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\VisualId;
use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * The narrowing methods return a narrowed copy, like filter(): they chain
 * (`visibleAt($now)->filedUnder($id)->withPagination(1, 10)`).
 *
 * @extends RepositoryInterface<Post>
 */
interface PostRepositoryInterface extends RepositoryInterface
{
    public function save(Post $post): void;

    public function remove(Post $post): void;

    /**
     * Addresses are unique within a language: the same slug may hold one post
     * per language.
     */
    public function findBySlug(Slug $slug, LocaleVO $locale): ?Post;

    /**
     * Posts written in that language only.
     */
    public function inLanguage(LocaleVO $locale): static;

    /**
     * The original first, then its translations by language.
     *
     * @return list<Post>
     */
    public function versionsOf(PostId $original): array;

    /**
     * The versions of several posts at once, by original (as a string), each
     * ordered as versionsOf() orders them; an original that does not exist
     * is left out.
     *
     * @param list<PostId> $originals
     *
     * @return array<string, list<Post>>
     */
    public function versionsOfEach(array $originals): array;

    /**
     * In the order of the identifiers given; unknown ones are left out.
     *
     * @param list<PostId> $ids
     *
     * @return list<Post>
     */
    public function findByIds(array $ids): array;

    /**
     * Only what the public may read at that instant, most recent first.
     */
    public function visibleAt(\DateTimeImmutable $now): static;

    public function filedUnder(CategoryId $categoryId): static;

    public function taggedWith(TagId $tagId): static;

    /**
     * The posts where every word of the search appears — title, excerpt or
     * text, accents and case aside — those with every word in the title
     * first. A search without a word of two letters or more finds nothing.
     */
    public function matching(string $search): static;

    public function featuredOnly(): static;

    public function countFiledUnder(CategoryId $categoryId): int;

    public function countTaggedWith(TagId $tagId): int;

    /**
     * The posts headed by this picture, whatever their status.
     *
     * @return list<Post>
     */
    public function withVisual(VisualId $visual): array;

    /**
     * How many posts the public may read at that instant, per category; the
     * categories without any are left out.
     *
     * @return array<string, int> category id (string form) => visible posts
     */
    public function countVisibleByCategory(\DateTimeImmutable $now): array;

    /**
     * Visible posts closest to this one: sharing the most categories and
     * tags, then the most recent. Never the post itself.
     *
     * @param positive-int $limit
     *
     * @return list<Post>
     */
    public function relatedTo(Post $post, \DateTimeImmutable $now, int $limit): array;
}
