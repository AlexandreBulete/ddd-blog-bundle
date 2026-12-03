<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindVersionsOfPosts;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindVersionsOfPostsHandler
{
    public function __construct(
        private PostRepositoryInterface $posts,
    ) {}

    /**
     * @return array<string, list<Post>>
     */
    public function __invoke(FindVersionsOfPostsQuery $query): array
    {
        return $this->posts->versionsOfEach($query->originals);
    }
}
