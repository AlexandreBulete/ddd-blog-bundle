<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Tests\Integration;

use AlexandreBulete\DddBlogBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddBlogBundle\Application\Check\PostChecker;
use AlexandreBulete\DddBlogBundle\Application\Command\CategorizePost\CategorizePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\CategorizePost\CategorizePostHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\ChangePostVisual\ChangePostVisualCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\ChangePostVisual\ChangePostVisualHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\CreateCategory\CreateCategoryCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\CreateCategory\CreateCategoryHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\DeletePost\DeletePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\DeletePost\DeletePostHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\DraftPost\DraftPostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\DraftPost\DraftPostHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\PublishPost\PublishPostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\PublishPost\PublishPostHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\RemoveCategory\RemoveCategoryCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\RemoveCategory\RemoveCategoryHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\TranslateCategory\TranslateCategoryCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\TranslateCategory\TranslateCategoryHandler;
use AlexandreBulete\DddBlogBundle\Application\Command\TranslatePost\TranslatePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\TranslatePost\TranslatePostHandler;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesHandler;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPost\FindPublishedPostHandler;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPost\FindPublishedPostQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsHandler;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPostVersions\FindPublishedPostVersionsHandler;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPostVersions\FindPublishedPostVersionsQuery;
use AlexandreBulete\DddBlogBundle\Application\Service\CategoryGuard;
use AlexandreBulete\DddBlogBundle\Application\Service\TagResolver;
use AlexandreBulete\DddBlogBundle\Domain\Exception\NotFoundBySlugException;
use AlexandreBulete\DddBlogBundle\Domain\Exception\SlugAlreadyUsedException;
use AlexandreBulete\DddBlogBundle\Domain\Exception\StillInUseException;
use AlexandreBulete\DddBlogBundle\Domain\Exception\UnknownCategoryException;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\VisualId;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\DoctrineCategoryRepository;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\DoctrinePostRepository;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\DoctrineTagRepository;
use AlexandreBulete\DddBlogBundle\Infrastructure\Text\AsciiSlugGenerator;
use AlexandreBulete\DddBlogBundle\Tests\Integration\Fixture\NullEventPublisher;
use AlexandreBulete\DddFoundation\Application\Check\CheckStatus;
use AlexandreBulete\DddFoundation\Application\Check\ContentCheck;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\HasTranslationsException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\TranslationExistsException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Ulid;

/**
 * The use cases against a real database: what the public sees, when.
 */
final class PublishingTest extends TestCase
{
    private EntityManagerInterface $em;
    private MockClock $clock;
    private DoctrinePostRepository $posts;
    private DoctrineCategoryRepository $categories;
    private DoctrineTagRepository $tags;
    private ConfiguredLocales $locales;

    protected function setUp(): void
    {
        $this->em = BlogDatabase::migrated();
        $this->clock = new MockClock('2026-11-20 10:00:00');
        $publisher = new NullEventPublisher();
        $this->posts = new DoctrinePostRepository($this->em, $publisher);
        $this->categories = new DoctrineCategoryRepository($this->em, $publisher);
        $this->tags = new DoctrineTagRepository($this->em, $publisher);
        $this->locales = new ConfiguredLocales(['fr', 'en'], BlogDatabase::DEFAULT_LOCALE);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->close();
    }

    #[Test]
    public function a_search_finds_published_posts_by_every_word_title_first(): void
    {
        $this->publish($this->draft('Lire en été', body: 'Les romans de la plage.'));
        $this->publish($this->draft('Romans d\'hiver', body: 'Pour l\'été aussi, à lire.'));
        $this->publish($this->draft('Poésie', body: 'Rien à voir.'));
        $this->draft('Été en brouillon', body: 'Lire plus tard.');

        self::assertSame(['Lire en été', 'Romans d\'hiver'], $this->titles(new FindPublishedPostsQuery(search: 'ÉTÉ lire')));
        self::assertSame(['Romans d\'hiver', 'Lire en été'], $this->titles(new FindPublishedPostsQuery(search: 'romans')));
        self::assertSame([], $this->titles(new FindPublishedPostsQuery(search: 'été poésie')));
        self::assertCount(0, $this->published(new FindPublishedPostsQuery(search: ' a ')));
    }

    #[Test]
    public function a_scheduled_post_appears_when_its_date_passes(): void
    {
        $post = $this->draft('Bientôt');
        $this->publish($post, $this->clock->now()->modify('+1 day'));

        self::assertCount(0, $this->published(new FindPublishedPostsQuery()));
        $this->assertNotFound('bientot');

        $this->clock->modify('+1 day');
        $this->em->clear();

        self::assertCount(1, $this->published(new FindPublishedPostsQuery()));
        self::assertSame('Bientôt', $this->findPublished('bientot')->title);
    }

    #[Test]
    public function a_post_is_listed_under_each_of_its_categories(): void
    {
        $novels = $this->category('Romans');
        $essays = $this->category('Essais');
        $both = $this->draft('Les deux', [$novels->id, $essays->id]);
        $one = $this->draft('Un seul', [$novels->id]);
        $this->publish($both);
        $this->publish($one);
        $this->em->clear();

        self::assertSame(['Un seul', 'Les deux'], $this->titles(new FindPublishedPostsQuery(categoryId: $novels->id)));
        self::assertSame(['Les deux'], $this->titles(new FindPublishedPostsQuery(categoryId: $essays->id)));
        self::assertSame(2, $this->posts->countFiledUnder($novels->id));
    }

    #[Test]
    public function only_categories_with_visible_posts_are_browsable(): void
    {
        $novels = $this->category('Romans');
        $essays = $this->category('Essais');
        $this->category('Vide');
        $this->publish($this->draft('Un roman', [$novels->id]));
        $this->publish($this->draft('Un autre', [$novels->id, $essays->id]));
        $this->publish($this->draft('Plus tard', [$essays->id]), $this->clock->now()->modify('+1 day'));
        $this->draft('Brouillon', [$essays->id]);
        $this->em->clear();

        $published = (new FindPublishedCategoriesHandler($this->posts, $this->categories, $this->locales, $this->clock))(new FindPublishedCategoriesQuery());

        self::assertSame(
            ['Essais' => 1, 'Romans' => 2],
            array_combine(
                array_map(static fn (PublishedCategory $c): string => $c->category->name, $published),
                array_map(static fn (PublishedCategory $c): int => $c->posts, $published),
            ),
        );
    }

    #[Test]
    public function recategorizing_moves_the_post_between_listings(): void
    {
        $novels = $this->category('Romans');
        $essays = $this->category('Essais');
        $post = $this->draft('Mobile', [$novels->id]);
        $this->publish($post);

        (new CategorizePostHandler($this->posts, new CategoryGuard($this->categories), $this->clock))(new CategorizePostCommand($post->id, [$essays->id]));
        $this->em->clear();

        self::assertSame([], $this->titles(new FindPublishedPostsQuery(categoryId: $novels->id)));
        self::assertSame(['Mobile'], $this->titles(new FindPublishedPostsQuery(categoryId: $essays->id)));
    }

    #[Test]
    public function tags_are_created_once_whatever_their_case(): void
    {
        $first = $this->draft('Premier', tags: ['Polar', 'Été']);
        $second = $this->draft('Second', tags: ['polar ']);
        $this->publish($first);
        $this->publish($second);
        $this->em->clear();

        self::assertCount(2, $this->tags->withoutPagination());
        $polar = $this->tags->findBySlug(Slug::fromString('polar'), LocaleVO::fromString('fr'));
        self::assertNotNull($polar);
        self::assertSame('Polar', $polar->name);
        self::assertSame(['Second', 'Premier'], $this->titles(new FindPublishedPostsQuery(tagId: $polar->id)));
    }

    #[Test]
    public function a_slug_is_unique(): void
    {
        $this->draft('Même titre');

        $this->expectException(SlugAlreadyUsedException::class);
        $this->draft('Même titre !');
    }

    #[Test]
    public function a_post_cannot_be_filed_under_an_unknown_category(): void
    {
        $this->expectException(UnknownCategoryException::class);
        $this->draft('Perdu', [CategoryId::generate()]);
    }

    #[Test]
    public function a_category_still_in_use_cannot_be_removed(): void
    {
        $novels = $this->category('Romans');
        $this->draft('Dedans', [$novels->id]);

        $this->expectException(StillInUseException::class);
        (new RemoveCategoryHandler($this->categories, $this->posts))(new RemoveCategoryCommand($novels->id));
    }

    #[Test]
    public function related_posts_share_the_most_categories_and_tags(): void
    {
        $novels = $this->category('Romans');
        $essays = $this->category('Essais');
        $post = $this->draft('Référence', [$novels->id, $essays->id], ['polar']);
        $close = $this->draft('Proche', [$novels->id, $essays->id], ['polar']);
        $far = $this->draft('Lointain', [$novels->id]);
        $unrelated = $this->draft('Sans rapport');
        $draft = $this->draft('Brouillon', [$novels->id, $essays->id], ['polar']);
        foreach ([$post, $close, $far, $unrelated] as $p) {
            $this->publish($p);
        }
        unset($draft);
        $this->em->clear();

        $reference = $this->posts->findBySlug(Slug::fromString('reference'), LocaleVO::fromString('fr'));
        self::assertNotNull($reference);
        $related = $this->posts->relatedTo($reference, $this->clock->now(), 3);

        self::assertSame(['Proche', 'Lointain', 'Sans rapport'], array_map(static fn (Post $p): string => $p->title, $related));
    }

    #[Test]
    public function a_post_listing_paginates(): void
    {
        foreach (range(1, 5) as $i) {
            $post = $this->draft("Article {$i}");
            $this->clock->modify('+1 minute');
            $this->publish($post);
        }

        $page = $this->published(new FindPublishedPostsQuery(page: 2, itemsPerPage: 2));

        self::assertSame(5, $page->count());
        self::assertSame(['Article 3', 'Article 2'], array_map(static fn (Post $p): string => $p->title, iterator_to_array($page, false)));
    }

    #[Test]
    public function the_posts_headed_by_a_visual_are_found_by_it(): void
    {
        $visual = VisualId::generate();
        foreach (['Second', 'Premier'] as $title) {
            (new ChangePostVisualHandler($this->posts, $this->clock))(new ChangePostVisualCommand($this->draft($title)->id, $visual));
        }
        $this->draft('Sans visuel');
        $this->em->clear();

        self::assertSame(['Premier', 'Second'], array_map(static fn (Post $post): string => $post->title, $this->posts->withVisual($visual)));
        self::assertSame([], $this->posts->withVisual(VisualId::generate()));
    }

    #[Test]
    public function a_translation_has_its_own_address_in_its_language(): void
    {
        $original = $this->draft('Le Horla');
        $this->publish($original);
        $english = $this->translate($original, 'en');
        $this->em->clear();

        // Same slug, two languages; the English draft is not readable yet.
        self::assertSame('fr', $this->findPublished('le-horla')->locale->value());
        self::assertSame([], $this->titles(new FindPublishedPostsQuery(locale: LocaleVO::fromString('en'))));

        $this->publish($english);
        $this->em->clear();
        self::assertSame('en', $this->findPublished('le-horla', 'en')->locale->value());
        self::assertSame(['Le Horla'], $this->titles(new FindPublishedPostsQuery(locale: LocaleVO::fromString('en'))));

        $versions = (new FindPublishedPostVersionsHandler($this->posts, $this->clock))(new FindPublishedPostVersionsQuery($english->id));
        self::assertSame(['fr', 'en'], array_map(static fn (Post $p): string => $p->locale->value(), $versions));
    }

    #[Test]
    public function one_version_per_language_of_the_site(): void
    {
        $original = $this->draft('Bel-Ami');
        $this->translate($original, 'en');

        try {
            $this->translate($original, 'en');
            self::fail('Expected the English version to exist already.');
        } catch (TranslationExistsException $e) {
            self::assertSame('en', $e->locale->value());
        }

        $this->expectException(UnknownLocaleException::class);
        $this->translate($original, 'de');
    }

    #[Test]
    public function a_translation_is_filed_under_its_categories_in_its_language(): void
    {
        $novels = $this->category('Romans');
        $essays = $this->category('Essais');
        $poetry = $this->category('Poésie');
        $englishNovels = $this->translateCategory($novels, 'en');
        // An English category of its own, holding the address a copy of "Poésie" would take.
        $this->category('Poésie', 'en');

        $english = $this->translate($this->draft('Une vie', [$novels->id, $essays->id, $poetry->id], ['Polar']), 'en');
        $this->em->clear();

        self::assertCount(2, $english->categoryIds);
        self::assertTrue($english->categoryIds[0]->equals($englishNovels->id));
        $englishEssays = $this->categories->findById($english->categoryIds[1]);
        self::assertNotNull($englishEssays);
        self::assertSame('en', $englishEssays->locale->value());
        self::assertTrue($englishEssays->originalId()->equals($essays->id));
        self::assertSame('Essais', $englishEssays->name);
        self::assertSame([], $english->tagIds);
        self::assertTrue($english->isTranslation());
    }

    #[Test]
    public function the_versions_of_several_records_are_read_at_once(): void
    {
        $novels = $this->category('Romans');
        $english = $this->translateCategory($novels, 'en');
        $post = $this->draft('Une vie');
        $this->translate($post, 'en');
        $this->em->clear();

        $categories = $this->categories->versionsOfEach([$english->originalId(), CategoryId::generate()]);
        self::assertSame([(string) $novels->id], array_keys($categories));
        self::assertSame(['fr', 'en'], array_map(static fn (Category $c): string => $c->locale->value(), $categories[(string) $novels->id]));

        $posts = $this->posts->versionsOfEach([$post->id]);
        self::assertSame(['fr', 'en'], array_map(static fn (Post $p): string => $p->locale->value(), $posts[(string) $post->id]));
        self::assertSame([], $this->posts->versionsOfEach([]));
    }

    #[Test]
    public function an_original_goes_after_its_translations(): void
    {
        $original = $this->draft('Pierre et Jean');
        $english = $this->translate($original, 'en');
        $delete = new DeletePostHandler($this->posts);

        try {
            $delete(new DeletePostCommand($original->id));
            self::fail('Expected the original to be kept while translated.');
        } catch (HasTranslationsException $e) {
            self::assertSame(['en'], $e->locales);
        }

        $delete(new DeletePostCommand($english->id));
        $delete(new DeletePostCommand($original->id));
        $this->em->clear();
        self::assertNull($this->posts->findById($original->id));
    }

    #[Test]
    public function tags_and_lists_stay_in_their_language(): void
    {
        $this->publish($this->draft('Premier', tags: ['Polar']));
        $this->publish($this->draft('First', tags: ['Polar'], locale: 'en'));
        $this->em->clear();

        $fr = $this->tags->findBySlug(Slug::fromString('polar'), LocaleVO::fromString('fr'));
        $en = $this->tags->findBySlug(Slug::fromString('polar'), LocaleVO::fromString('en'));
        self::assertNotNull($fr);
        self::assertNotNull($en);
        self::assertFalse($fr->id->equals($en->id));
        self::assertSame(['Premier'], $this->titles(new FindPublishedPostsQuery()));
        self::assertSame(['First'], $this->titles(new FindPublishedPostsQuery(locale: LocaleVO::fromString('en'))));
    }

    #[Test]
    public function a_post_is_checked_with_its_text_its_categories_and_its_translations(): void
    {
        $post = $this->draft('Lire', body: 'Quelques mots, sans lien.');
        $this->publish($post);
        $translation = $this->translate($post, 'en');
        $category = $this->category('Romans');
        $translatedCategory = $this->translateCategory($category, 'en');
        $this->em->clear();

        $checks = (new PostChecker($this->posts, $this->locales, $this->clock, 300))->check(PostChecker::KIND, [(string) $post->id, (string) $translation->id, 'unknown']);

        self::assertSame([(string) $post->id, (string) $translation->id], array_keys($checks));
        $original = self::byId($checks[(string) $post->id]);
        self::assertSame(CheckStatus::Review, $original['text.words']->status);
        self::assertSame(CheckStatus::Review, $original['text.internal_link']->status);
        self::assertSame(CheckStatus::Review, $original['blog.category']->status);
        // The English version exists, but is a copy, offline.
        self::assertTrue($original['translation.versions']->isOk());
        self::assertSame(CheckStatus::Review, $original['translation.translated']->status);
        $english = self::byId($checks[(string) $translation->id]);
        self::assertSame(CheckStatus::Review, $english['translation.translated']->status);
        self::assertSame(CheckStatus::Review, $english['translation.online']->status);

        // The back office spells the same id as a ULID: the answer comes under it.
        $asUlid = Ulid::fromString((string) $post->id)->toBase32();
        self::assertSame([$asUlid], array_keys((new PostChecker($this->posts, $this->locales, $this->clock, 300))->check(PostChecker::KIND, [$asUlid])));

        $categories = (new CategoryChecker($this->categories, $this->locales))->check(CategoryChecker::KIND, [(string) $translatedCategory->id]);
        self::assertSame('translation.translated', $categories[(string) $translatedCategory->id][0]->id);
        self::assertSame(CheckStatus::Review, $categories[(string) $translatedCategory->id][0]->status);
    }

    /**
     * @param list<ContentCheck> $checks
     *
     * @return array<string, ContentCheck>
     */
    private static function byId(array $checks): array
    {
        $byId = [];
        foreach ($checks as $check) {
            $byId[$check->id] = $check;
        }

        return $byId;
    }

    /**
     * @param list<CategoryId> $categoryIds
     * @param list<string>     $tags
     */
    private function draft(string $title, array $categoryIds = [], array $tags = [], string $body = 'Quelques mots.', ?string $locale = null): Post
    {
        $slugger = new AsciiSlugGenerator();

        return (new DraftPostHandler($this->posts, $slugger, new CategoryGuard($this->categories), new TagResolver($this->tags, $slugger), $this->locales, $this->clock))(
            new DraftPostCommand(title: $title, body: $body, categoryIds: $categoryIds, tags: $tags, locale: $locale === null ? null : LocaleVO::fromString($locale)),
        );
    }

    private function translate(Post $post, string $locale): Post
    {
        return (new TranslatePostHandler($this->posts, $this->categories, $this->locales, $this->clock))(new TranslatePostCommand($post->id, LocaleVO::fromString($locale)));
    }

    private function translateCategory(Category $category, string $locale): Category
    {
        return (new TranslateCategoryHandler($this->categories, $this->locales, $this->clock))(new TranslateCategoryCommand($category->id, LocaleVO::fromString($locale)));
    }

    private function publish(Post $post, ?\DateTimeImmutable $at = null): void
    {
        (new PublishPostHandler($this->posts, $this->clock))(new PublishPostCommand($post->id, $at));
    }

    private function category(string $name, ?string $locale = null): Category
    {
        return (new CreateCategoryHandler($this->categories, new AsciiSlugGenerator(), $this->locales, $this->clock))(new CreateCategoryCommand($name, locale: $locale === null ? null : LocaleVO::fromString($locale)));
    }

    private function published(FindPublishedPostsQuery $query): DoctrinePostRepository
    {
        $result = (new FindPublishedPostsHandler($this->posts, $this->locales, $this->clock))($query);
        self::assertInstanceOf(DoctrinePostRepository::class, $result);

        return $result;
    }

    /**
     * @return list<string>
     */
    private function titles(FindPublishedPostsQuery $query): array
    {
        return array_map(static fn (Post $p): string => $p->title, iterator_to_array($this->published($query), false));
    }

    private function findPublished(string $slug, ?string $locale = null): Post
    {
        return (new FindPublishedPostHandler($this->posts, $this->locales, $this->clock))(new FindPublishedPostQuery(Slug::fromString($slug), $locale === null ? null : LocaleVO::fromString($locale)));
    }

    private function assertNotFound(string $slug): void
    {
        try {
            $this->findPublished($slug);
            self::fail("{$slug} should not be visible");
        } catch (NotFoundBySlugException) {
            $this->addToAssertionCount(1);
        }
    }
}
