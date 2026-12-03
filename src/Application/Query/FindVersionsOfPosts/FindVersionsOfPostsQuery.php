<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindVersionsOfPosts;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * The versions of several posts at once, whatever their status, by original:
 * what a list of the back office shows of each one's other languages.
 *
 * @implements QueryInterface<array<string, list<Post>>>
 */
final readonly class FindVersionsOfPostsQuery implements QueryInterface
{
    /**
     * @param list<PostId> $originals
     */
    public function __construct(
        public array $originals,
    ) {}
}
