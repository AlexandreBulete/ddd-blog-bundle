<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A category was created as the translation of another.
 */
final readonly class CategoryTranslated implements DomainEvent
{
    public function __construct(
        public string $categoryId,
        public string $originalId,
        public string $locale,
    ) {}
}
