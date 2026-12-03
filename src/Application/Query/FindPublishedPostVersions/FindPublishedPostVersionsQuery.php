<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPostVersions;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * The versions of a post the public may read now, the post itself included:
 * the languages a reader can switch to.
 *
 * @implements QueryInterface<list<Post>>
 */
#[PublicAccess]
final readonly class FindPublishedPostVersionsQuery implements QueryInterface
{
    public function __construct(
        public PostId $id,
    ) {}
}
