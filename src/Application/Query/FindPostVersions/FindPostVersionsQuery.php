<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindPostVersions;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * Every version of a post, whatever its status: the original first, then its
 * translations. For the back office.
 *
 * @implements QueryInterface<list<Post>>
 */
final readonly class FindPostVersionsQuery implements QueryInterface
{
    public function __construct(
        public PostId $id,
    ) {}
}
