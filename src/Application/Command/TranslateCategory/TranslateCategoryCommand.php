<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Command\TranslateCategory;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;

/**
 * Starts the version of a category in another language of the site, to
 * rename. One version per language.
 *
 * @implements CommandInterface<Category>
 */
final readonly class TranslateCategoryCommand implements CommandInterface
{
    public function __construct(
        public CategoryId $id,
        public LocaleVO $locale,
    ) {}
}
