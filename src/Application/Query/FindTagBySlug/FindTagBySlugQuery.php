<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Query\FindTagBySlug;

use AlexandreBulete\DddBlogBundle\Domain\Model\Tag;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * @implements QueryInterface<Tag>
 */
#[PublicAccess]
final readonly class FindTagBySlugQuery implements QueryInterface
{
    public function __construct(
        public Slug $slug,
        /** The site's default language when null. */
        public ?LocaleVO $locale = null,
    ) {}
}
