<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Mcp;

use AlexandreBulete\DddBlogBundle\Application\Check\PostChecker;
use AlexandreBulete\DddBlogBundle\Application\Command\CategorizePost\CategorizePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\ChangePostSlug\ChangePostSlugCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\DraftPost\DraftPostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\PublishPost\PublishPostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\RetitlePost\RetitlePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\RewritePost\RewritePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\TagPost\TagPostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\TranslatePost\TranslatePostCommand;
use AlexandreBulete\DddBlogBundle\Application\Command\UnpublishPost\UnpublishPostCommand;
use AlexandreBulete\DddBlogBundle\Application\Query\FindCategories\FindCategoriesQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindCategoriesByIds\FindCategoriesByIdsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPost\FindPostQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPosts\FindPostsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPostVersions\FindPostVersionsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindTagsByIds\FindTagsByIdsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Model\PostStatus;
use AlexandreBulete\DddBlogBundle\Domain\Model\Tag;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddMcpBundle\Tool\Addresses;
use AlexandreBulete\DddMcpBundle\Tool\Checks;
use AlexandreBulete\DddMcpBundle\Tool\LiveText;
use AlexandreBulete\DddMcpBundle\Tool\Locales;
use AlexandreBulete\DddMcpBundle\Tool\PublicationDate;
use AlexandreBulete\DddMcpBundle\Tool\ToolsInstructions;
use AlexandreBulete\DddMcpBundle\Tool\UseCases;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;

/**
 * The blog's posts and categories, as an MCP client sees them: through this
 * bundle's use cases. Loaded only when ddd-mcp-bundle is installed.
 */
final readonly class PostTools implements ToolsInstructions
{
    public static function instructions(): string
    {
        return 'Blog posts (list_posts, get_post, create_post, write_post, translate_post, publish_post, unpublish_post) are filed under categories of their own language (list_categories) and free tags; publish_post at a future date schedules the post. Run post_checks before handing a post back.';
    }

    private const int PAGE_SIZE = 50;

    public function __construct(
        private UseCases $useCases,
        private Locales $locales,
        private Checks $checks,
        private LiveText $liveText,
    ) {
    }

    /**
     * Lists the blog posts in every state (draft, scheduled, published, archived), most recently created first.
     * "total" counts every matching post; "hasMore" says whether a next page exists.
     *
     * @param string|null $locale an enabled language code to list only that language's posts (an unknown one is refused, with the enabled ones)
     * @param int         $page   the page, 50 posts each, from 1
     *
     * @return array{page: int, lastPage: int, total: int, hasMore: bool, posts: list<array{id: string, locale: string, original: string|null, title: string, status: string, publishedAt: string|null, featured: bool}>}
     */
    #[McpTool(name: 'list_posts', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function list(?string $locale = null, int $page = 1): array
    {
        $page = max(1, $page);
        $found = $this->useCases->ask(new FindPostsQuery(
            page: $page,
            itemsPerPage: self::PAGE_SIZE,
            criteria: $this->localeCriteria($locale),
            withSorting: ['createdAt' => 'desc'],
        ));
        $paginator = $found->paginator();
        /** @var list<Post> $posts */
        $posts = iterator_to_array($found, false);
        $lastPage = max(1, $paginator?->getLastPage() ?? 1);

        return [
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $paginator?->getTotalItems() ?? \count($posts),
            'hasMore' => $page < $lastPage,
            'posts' => array_map(static fn (Post $post): array => [
                'id' => (string) $post->id,
                'locale' => $post->locale->value(),
                'original' => null !== $post->translationOf ? (string) $post->translationOf : null,
                'title' => $post->title,
                'status' => $post->status->value,
                'publishedAt' => $post->publishedAt?->format(\DATE_ATOM),
                'featured' => $post->featured,
            ], $posts),
        ];
    }

    /**
     * Lists the blog's categories, to file a post under: their ids go into create_post and write_post. A post takes categories of its own language.
     *
     * @param string|null $locale an enabled language code to list only that language's categories
     *
     * @return array{categories: list<array{id: string, locale: string, name: string, description: string|null}>}
     */
    #[McpTool(name: 'list_categories', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function categories(?string $locale = null): array
    {
        $found = $this->useCases->ask(new FindCategoriesQuery(criteria: $this->localeCriteria($locale), withSorting: ['name' => 'asc']));
        /** @var list<Category> $categories */
        $categories = iterator_to_array($found->withoutPagination(), false);

        return ['categories' => array_map(static fn (Category $category): array => [
            'id' => (string) $category->id,
            'locale' => $category->locale->value(),
            'name' => $category->name,
            'description' => $category->description,
        ], $categories)];
    }

    /**
     * Reads one post in full: title, excerpt, text (Markdown), state, categories, tags, and its versions in the other languages.
     *
     * @param string $id the post's id, as list_posts gives it
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get_post', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function get(string $id): array
    {
        $post = $this->useCases->ask(new FindPostQuery(self::postId($id)));
        $versions = $this->useCases->ask(new FindPostVersionsQuery($post->id));
        $categories = [] === $post->categoryIds ? [] : $this->useCases->ask(new FindCategoriesByIdsQuery($post->categoryIds));
        $tags = [] === $post->tagIds ? [] : $this->useCases->ask(new FindTagsByIdsQuery($post->tagIds));

        return [
            'id' => (string) $post->id,
            'locale' => $post->locale->value(),
            'original' => null !== $post->translationOf ? (string) $post->translationOf : null,
            'status' => $post->status->value,
            'publishedAt' => $post->publishedAt?->format(\DATE_ATOM),
            'featured' => $post->featured,
            'slug' => $post->slug->value(),
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'categories' => array_map(static fn (Category $category): array => ['id' => (string) $category->id, 'name' => $category->name], $categories),
            'tags' => array_map(static fn (Tag $tag): string => $tag->name, $tags),
            'versions' => array_map(static fn (Post $version): array => [
                'id' => (string) $version->id,
                'locale' => $version->locale->value(),
                'status' => $version->status->value,
                'title' => $version->title,
            ], $versions),
        ];
    }

    /**
     * The content checks of a post, as the back office shows them: what is fine ("ok"), what to look at ("review"), what is missing ("missing").
     *
     * @param string $id the post's id
     *
     * @return array{status: string, passed: int, total: int, checks: list<array{id: string, status: string, message: string}>}
     */
    #[McpTool(name: 'post_checks', annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false))]
    public function checks(string $id): array
    {
        return $this->checks->of(PostChecker::KIND, self::postId($id)->toRfc4122());
    }

    /**
     * Writes a new blog post, as a draft: publish_post (or the back office) publishes it. Its address is derived from the title.
     *
     * @param string            $title      the post's title
     * @param string            $body       the post's text, in Markdown
     * @param string|null       $excerpt    a short introduction, shown in the lists
     * @param string|null       $locale     an enabled language code; the site's default language when left out
     * @param list<string>|null $categories category ids from list_categories, in the post's language
     * @param list<string>|null $tags       tag names, created when new
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'create_post', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function create(string $title, string $body, ?string $excerpt = null, ?string $locale = null, ?array $categories = null, ?array $tags = null): array
    {
        $post = $this->useCases->dispatch(new DraftPostCommand(
            title: $title,
            body: $body,
            excerpt: $excerpt,
            categoryIds: self::categoryIds($categories ?? []),
            tags: self::names($tags ?? []),
            locale: null !== $locale && '' !== $locale ? $this->locales->enabled($locale) : null,
        ));

        return $this->get((string) $post->id);
    }

    /**
     * Writes a post. Each field left out (null) keeps its current value; an empty string clears the excerpt, an empty list the categories or tags.
     * A published or scheduled post is live: changing it needs the publishing permission, otherwise only drafts can be written.
     *
     * @param string            $id         the post's id
     * @param string|null       $title      the post's title
     * @param string|null       $body       the post's text, in Markdown
     * @param string|null       $excerpt    a short introduction, shown in the lists
     * @param list<string>|null $categories category ids from list_categories: replaces the post's categories
     * @param list<string>|null $tags       tag names: replaces the post's tags
     * @param string|null       $slug       the address's last part: lowercase letters and digits separated by hyphens, unique per language; the old address then redirects to the new one
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'write_post', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function write(string $id, ?string $title = null, ?string $body = null, ?string $excerpt = null, ?array $categories = null, ?array $tags = null, ?string $slug = null): array
    {
        if (null === $title && null === $body && null === $excerpt && null === $categories && null === $tags && null === $slug) {
            throw new ToolCallException('Nothing to write: give at least one of title, body, excerpt, categories, tags, slug.');
        }
        $post = $this->useCases->ask(new FindPostQuery(self::postId($id)));
        $this->liveText->guard(PostStatus::Published === $post->status, 'blog.publish_post', 'post');

        if (null !== $title && $title !== $post->title) {
            $this->useCases->dispatch(new RetitlePostCommand($post->id, $title));
        }
        if (null !== $body || null !== $excerpt) {
            $this->useCases->dispatch(new RewritePostCommand(
                $post->id,
                $body ?? $post->body,
                null === $excerpt ? $post->excerpt : ('' === $excerpt ? null : $excerpt),
            ));
        }
        if (null !== $categories) {
            $this->useCases->dispatch(new CategorizePostCommand($post->id, self::categoryIds($categories)));
        }
        if (null !== $tags) {
            $this->useCases->dispatch(new TagPostCommand($post->id, self::names($tags)));
        }
        if (null !== $slug && $slug !== $post->slug->value()) {
            $this->useCases->dispatch(new ChangePostSlugCommand($post->id, Addresses::slug(Slug::class, $slug)));
        }

        return $this->get((string) $post->id);
    }

    /**
     * Starts a post in another language: a draft copy of the original, to rewrite with write_post.
     * One version per language; the language must be enabled on the site. It keeps the original's address unless "slug" gives its own, in that language.
     *
     * @param string      $id     the id of the post to translate (the original or any of its versions)
     * @param string      $locale the language to translate into
     * @param string|null $slug   the translation's address, in its language
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'translate_post', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function translate(string $id, string $locale, ?string $slug = null): array
    {
        $original = $this->useCases->ask(new FindPostQuery(self::postId($id)));
        $address = null === $slug ? null : Addresses::slug(Slug::class, $slug);
        $translation = $this->useCases->dispatch(new TranslatePostCommand($original->originalId(), $this->locales->enabled($locale)));
        if (null !== $address && !$address->equals($translation->slug)) {
            $this->useCases->dispatch(new ChangePostSlugCommand($translation->id, $address));
        }

        return $this->get((string) $translation->id);
    }

    /**
     * @return array<string, string>
     */
    private function localeCriteria(?string $locale): array
    {
        return null !== $locale && '' !== $locale ? ['locale' => $this->locales->enabled($locale)->value()] : [];
    }

    /**
     * Publishes a post: it goes online now, or on the date given. Publishing a published post moves its date. An empty post cannot be published.
     * Needs the publishing permission. Run post_checks first: the result carries them.
     *
     * @param string      $id the post's id
     * @param string|null $at when to publish, an ISO 8601 date-time; now when left out
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'publish_post', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function publish(string $id, ?string $at = null): array
    {
        $this->useCases->dispatch(new PublishPostCommand(self::postId($id), PublicationDate::parse($at)));

        return $this->get($id) + ['checks' => $this->checks($id)];
    }

    /**
     * Takes a published post off the site: it goes back to draft. Needs the unpublishing permission.
     *
     * @param string $id the post's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'unpublish_post', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false))]
    public function unpublish(string $id): array
    {
        $this->useCases->dispatch(new UnpublishPostCommand(self::postId($id)));

        return $this->get($id);
    }

    /**
     * @param array<mixed> $ids
     *
     * @return list<CategoryId>
     */
    private static function categoryIds(array $ids): array
    {
        $categories = [];
        foreach ($ids as $id) {
            try {
                $categories[] = CategoryId::fromString(\is_string($id) ? $id : '');
            } catch (\InvalidArgumentException) {
                throw new ToolCallException(\sprintf('"%s" is not a category id: take one from list_categories.', \is_scalar($id) ? (string) $id : get_debug_type($id)));
            }
        }

        return $categories;
    }

    /**
     * The tag names a client sent, whatever shape the JSON had.
     *
     * @param array<mixed> $tags
     *
     * @return list<string>
     */
    private static function names(array $tags): array
    {
        return array_values(array_filter($tags, \is_string(...)));
    }

    private static function postId(string $id): PostId
    {
        try {
            return PostId::fromString($id);
        } catch (\InvalidArgumentException) {
            throw new ToolCallException(\sprintf('"%s" is not a post id: take one from list_posts.', $id));
        }
    }
}
