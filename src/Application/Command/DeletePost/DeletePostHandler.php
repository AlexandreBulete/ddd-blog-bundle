<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Command\DeletePost;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\HasTranslationsException;

#[AsCommandHandler]
final readonly class DeletePostHandler
{
    public function __construct(
        private PostRepositoryInterface $posts,
    ) {}

    public function __invoke(DeletePostCommand $command): void
    {
        $post = $this->posts->findById($command->id)
            ?? throw new EntityNotFoundException(Post::class, $command->id);
        if (!$post->isTranslation()) {
            $translations = array_values(array_filter(
                $this->posts->versionsOf($post->id),
                static fn (Post $version): bool => $version->isTranslation(),
            ));
            if ($translations !== []) {
                throw new HasTranslationsException(array_map(static fn (Post $version): string => $version->locale->value(), $translations));
            }
        }

        $post->delete();
        $this->posts->remove($post);
    }
}
