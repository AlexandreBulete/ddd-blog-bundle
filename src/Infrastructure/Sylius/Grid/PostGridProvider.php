<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddBlogBundle\Application\Check\PostChecker;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPosts\FindPostsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindVersionsOfPosts\FindVersionsOfPostsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Model\PostStatus;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\PostResource;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\PostResourceFactory;
use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddFoundation\Application\Check\FindContentChecksQuery;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSyliusBundle\Grid\GridPageResolver;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationCoverage;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Pagerfanta\Adapter\FixedAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;

/**
 * Feeds the grid through the query bus; pagination already happened in the
 * repository, hence FixedAdapter.
 */
final readonly class PostGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private PostResourceFactory $resources,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return PagerfantaInterface<PostResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var array<string, mixed> $criteria */
        $criteria = $parameters->get('criteria', []);
        /** @var array<string, string> $sorting */
        $sorting = $parameters->get('sorting', $grid->getSorting());

        $models = $this->queryBus->ask(new FindPostsQuery(
            page: GridPageResolver::getCurrentPage($grid, $parameters),
            itemsPerPage: GridPageResolver::getItemsPerPage($grid, $parameters),
            criteria: LocaleFilter::criteria($criteria, $this->locales),
            withSorting: $sorting,
        ));

        /** @var list<Post> $posts */
        $posts = iterator_to_array($models, false);
        $data = $this->resources->forList($posts);
        $families = $this->families($posts);
        if ($families !== null) {
            $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());
            foreach ($posts as $i => $post) {
                $data[$i]->translations = TranslationCoverage::badges((string) $post->id, $families[(string) $post->originalId()] ?? [], $locales);
            }
        }
        // The checks of the whole page, in one query.
        /** @var array<string, ContentChecks> $checks */
        $checks = $this->queryBus->ask(new FindContentChecksQuery(PostChecker::KIND, array_map(static fn (Post $post): string => (string) $post->id, $posts)));
        foreach ($posts as $i => $post) {
            $data[$i]->checks = $checks[(string) $post->id] ?? null;
        }

        return new Pagerfanta(new FixedAdapter($models->count(), $data));
    }

    /**
     * The versions of the listed posts, in one query; null on a site in one
     * language, where there is nothing to show.
     *
     * @param list<Post> $posts
     *
     * @return array<string, list<TranslationVersion>>|null
     */
    private function families(array $posts): ?array
    {
        if (!$this->locales->isMultilingual() || $posts === []) {
            return null;
        }

        $originals = [];
        foreach ($posts as $post) {
            $originals[(string) $post->originalId()] = $post->originalId();
        }
        /** @var array<string, list<Post>> $versions */
        $versions = $this->queryBus->ask(new FindVersionsOfPostsQuery(array_values($originals)));

        return array_map(
            static fn (array $family): array => array_map(
                static fn (Post $version): TranslationVersion => new TranslationVersion(
                    (string) $version->id,
                    $version->locale->value(),
                    $version->title,
                    $version->status === PostStatus::Published,
                    false,
                ),
                $family,
            ),
            $versions,
        );
    }
}
