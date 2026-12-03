<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindPostVersions;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;

#[AsQueryHandler]
final readonly class FindPostVersionsHandler
{
    public function __construct(
        private PostRepositoryInterface $posts,
    ) {}

    /**
     * @return list<Post>
     */
    public function __invoke(FindPostVersionsQuery $query): array
    {
        $post = $this->posts->findById($query->id)
            ?? throw new EntityNotFoundException(Post::class, $query->id);

        return $this->posts->versionsOf($post->originalId());
    }
}
