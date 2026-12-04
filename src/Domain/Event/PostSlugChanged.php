<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A post moved: links to the previous slug no longer reach it.
 */
final readonly class PostSlugChanged implements DomainEvent
{
    public function __construct(
        public string $postId,
        public string $slug,
        public string $previousSlug,
        /** The language of the address: the same slug may hold one record per language. Null from an event recorded by an older version. */
        public ?string $locale = null,
    ) {}
}
