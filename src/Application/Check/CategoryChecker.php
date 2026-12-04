<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Check;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheckerInterface;
use AlexandreBulete\DddFoundation\Application\Check\TranslatedVersion;
use AlexandreBulete\DddFoundation\Application\Check\TranslationChecks;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;

/**
 * A category's checks: its translations, renamed in their language (a
 * category created by translating a post keeps the original's name until
 * then). A category has no state of its own: every version counts as online.
 */
final readonly class CategoryChecker implements ContentCheckerInterface
{
    public const string KIND = 'blog.category';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
    ) {}

    public function supports(string $kind): bool
    {
        return $kind === self::KIND;
    }

    public function check(string $kind, array $ids): array
    {
        $asGiven = [];
        foreach ($ids as $id) {
            $parsed = self::id($id);
            if ($parsed !== null) {
                // The same ULID may be spelled another way: answer under the id as given.
                $asGiven[(string) $parsed] = $id;
            }
        }
        $categories = $this->categories->findByIds(array_map(CategoryId::fromString(...), array_keys($asGiven)));
        $originals = [];
        foreach ($categories as $category) {
            $originals[(string) $category->originalId()] = $category->originalId();
        }
        $families = $this->categories->versionsOfEach(array_values($originals));
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        $checks = [];
        foreach ($categories as $category) {
            $family = array_map(
                static fn (Category $version): TranslatedVersion => new TranslatedVersion((string) $version->id, $version->locale->value(), $version->name, true),
                $families[(string) $category->originalId()] ?? [$category],
            );
            $checks[$asGiven[(string) $category->id]] = TranslationChecks::of((string) $category->id, $family, $locales);
        }

        return $checks;
    }

    private static function id(string $id): ?CategoryId
    {
        try {
            return CategoryId::fromString($id);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
