<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A post was created as the translation of another.
 */
final readonly class PostTranslated implements DomainEvent
{
    public function __construct(
        public string $postId,
        public string $originalId,
        public string $locale,
    ) {}
}
