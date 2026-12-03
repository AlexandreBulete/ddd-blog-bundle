<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Application\Command\TranslatePost;

use AlexandreBulete\DddBlogBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\EntityNotFoundException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\TranslationExistsException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class TranslatePostHandler
{
    public function __construct(
        private PostRepositoryInterface $posts,
        private CategoryRepositoryInterface $categories,
        private LocalesInterface $locales,
        private ClockInterface $clock,
    ) {}

    public function __invoke(TranslatePostCommand $command): Post
    {
        $post = $this->posts->findById($command->id)
            ?? throw new EntityNotFoundException(Post::class, $command->id);
        if (!$this->locales->isEnabled($command->locale)) {
            throw new UnknownLocaleException($command->locale);
        }
        foreach ($this->posts->versionsOf($post->originalId()) as $version) {
            if ($version->locale->equals($command->locale)) {
                throw new TranslationExistsException($command->locale, $version->title);
            }
        }
        // The same address in the other language, the usual case; otherwise
        // the address is changed on the translation, after.
        if ($this->posts->findBySlug($post->slug, $command->locale) !== null) {
            throw new SlugAlreadyUsedException('post', $post->slug);
        }

        $translation = $post->translateInto(
            PostId::generate(),
            $command->locale,
            $this->categoriesIn($post->categoryIds, $command->locale),
            $this->clock->now(),
        );
        $this->posts->save($translation);

        return $translation;
    }

    /**
     * The version of each category in that language; a category not
     * translated yet is left out (the post is filed again once it is).
     *
     * @param list<CategoryId> $ids
     *
     * @return list<CategoryId>
     */
    private function categoriesIn(array $ids, LocaleVO $locale): array
    {
        $translated = [];
        foreach ($this->categories->findByIds($ids) as $category) {
            foreach ($this->categories->versionsOf($category->originalId()) as $version) {
                if ($version->locale->equals($locale)) {
                    $translated[] = $version->id;
                }
            }
        }

        return $translated;
    }
}
