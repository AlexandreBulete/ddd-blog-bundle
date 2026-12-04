<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Check;

use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Check\CheckStatus;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheck;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheckerInterface;
use AlexandreBulete\DddFoundation\Application\Check\MarkdownChecks;
use AlexandreBulete\DddFoundation\Application\Check\TranslatedVersion;
use AlexandreBulete\DddFoundation\Application\Check\TranslationChecks;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use Psr\Clock\ClockInterface;

/**
 * A post's checks: its text (length, pictures, links), its categories, its
 * translations. A version counts as online once readable by the public.
 */
final readonly class PostChecker implements ContentCheckerInterface
{
    public const string KIND = 'blog.post';

    public function __construct(
        private PostRepositoryInterface $posts,
        private LocalesInterface $locales,
        private ClockInterface $clock,
        // Below it, a post's text is to review (blog.checks.post_min_words).
        private int $minWords = 300,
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
        $posts = $this->posts->findByIds(array_map(PostId::fromString(...), array_keys($asGiven)));
        $originals = [];
        foreach ($posts as $post) {
            $originals[(string) $post->originalId()] = $post->originalId();
        }
        $families = $this->posts->versionsOfEach(array_values($originals));
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());
        $now = $this->clock->now();

        $checks = [];
        foreach ($posts as $post) {
            $family = array_map(
                static fn (Post $version): TranslatedVersion => new TranslatedVersion((string) $version->id, $version->locale->value(), $version->title, $version->isVisibleAt($now)),
                $families[(string) $post->originalId()] ?? [$post],
            );
            $checks[$asGiven[(string) $post->id]] = [
                ...MarkdownChecks::of($post->body, $this->minWords),
                $post->categoryIds === []
                    ? new ContentCheck('blog.category', CheckStatus::Review, 'blog.checks.category_missing')
                    : new ContentCheck('blog.category', CheckStatus::Ok, 'blog.checks.category_ok'),
                ...TranslationChecks::of((string) $post->id, $family, $locales),
            ];
        }

        return $checks;
    }

    private static function id(string $id): ?PostId
    {
        try {
            return PostId::fromString($id);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
