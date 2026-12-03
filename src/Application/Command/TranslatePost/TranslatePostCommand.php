<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Command\TranslatePost;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * Starts the version of a post in another language of the site: a draft,
 * copy of the post to rewrite. One version per language.
 *
 * @implements CommandInterface<Post>
 */
final readonly class TranslatePostCommand implements CommandInterface
{
    public function __construct(
        public PostId $id,
        public LocaleVO $locale,
    ) {}
}
