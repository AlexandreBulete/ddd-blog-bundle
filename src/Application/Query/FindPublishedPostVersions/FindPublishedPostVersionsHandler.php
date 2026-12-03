<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPostVersions;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use Psr\Clock\ClockInterface;

#[AsQueryHandler]
final readonly class FindPublishedPostVersionsHandler
{
    public function __construct(
        private PostRepositoryInterface $posts,
        private ClockInterface $clock,
    ) {}

    /**
     * @return list<Post>
     */
    public function __invoke(FindPublishedPostVersionsQuery $query): array
    {
        $post = $this->posts->findById($query->id)
            ?? throw new EntityNotFoundException(Post::class, $query->id);

        $now = $this->clock->now();

        return array_values(array_filter(
            $this->posts->versionsOf($post->originalId()),
            static fn (Post $version): bool => $version->isVisibleAt($now),
        ));
    }
}
