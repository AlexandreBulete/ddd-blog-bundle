<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Command\TranslateCategory;

use AlexandreBulete\DddBlogBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\TranslationExistsException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class TranslateCategoryHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
        private ClockInterface $clock,
    ) {}

    public function __invoke(TranslateCategoryCommand $command): Category
    {
        $category = $this->categories->findById($command->id)
            ?? throw new EntityNotFoundException(Category::class, $command->id);
        if (!$this->locales->isEnabled($command->locale)) {
            throw new UnknownLocaleException($command->locale);
        }
        foreach ($this->categories->versionsOf($category->originalId()) as $version) {
            if ($version->locale->equals($command->locale)) {
                throw new TranslationExistsException($command->locale, $version->name);
            }
        }
        if ($this->categories->findBySlug($category->slug, $command->locale) !== null) {
            throw new SlugAlreadyUsedException('category', $category->slug);
        }

        $translation = $category->translateInto(CategoryId::generate(), $command->locale, $this->clock->now());
        $this->categories->save($translation);

        return $translation;
    }
}
