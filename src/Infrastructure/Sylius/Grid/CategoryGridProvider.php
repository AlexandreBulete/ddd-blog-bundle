<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddBlogBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddBlogBundle\Application\Query\FindCategories\FindCategoriesQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindVersionsOfCategories\FindVersionsOfCategoriesQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\CategoryResource;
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
final readonly class CategoryGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
    ) {}

    /**
     * @return PagerfantaInterface<CategoryResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var array<string, mixed> $criteria */
        $criteria = $parameters->get('criteria', []);
        /** @var array<string, string> $sorting */
        $sorting = $parameters->get('sorting', $grid->getSorting());

        $models = $this->queryBus->ask(new FindCategoriesQuery(
            page: GridPageResolver::getCurrentPage($grid, $parameters),
            itemsPerPage: GridPageResolver::getItemsPerPage($grid, $parameters),
            criteria: LocaleFilter::criteria($criteria, $this->locales),
            withSorting: $sorting,
        ));

        /** @var list<Category> $categories */
        $categories = iterator_to_array($models, false);
        $families = $this->families($categories);
        $locales = array_map(static fn ($locale): string => $locale->value(), $this->locales->enabled());

        // The checks of the whole page, in one query: only translations, so only where there are several languages.
        $checks = [];
        if ($families !== null) {
            /** @var array<string, ContentChecks> $checks */
            $checks = $this->queryBus->ask(new FindContentChecksQuery(CategoryChecker::KIND, array_map(static fn (Category $category): string => (string) $category->id, $categories)));
        }

        $data = [];
        foreach ($categories as $category) {
            $resource = CategoryResource::fromModel($category);
            if ($families !== null) {
                $resource->translations = TranslationCoverage::badges((string) $category->id, $families[(string) $category->originalId()] ?? [], $locales);
            }
            $resource->checks = $checks[(string) $category->id] ?? null;
            $data[] = $resource;
        }

        return new Pagerfanta(new FixedAdapter($models->count(), $data));
    }

    /**
     * The versions of the listed categories, in one query; null on a site in
     * one language, where there is nothing to show.
     *
     * @param list<Category> $categories
     *
     * @return array<string, list<TranslationVersion>>|null
     */
    private function families(array $categories): ?array
    {
        if (!$this->locales->isMultilingual() || $categories === []) {
            return null;
        }

        $originals = [];
        foreach ($categories as $category) {
            $originals[(string) $category->originalId()] = $category->originalId();
        }
        /** @var array<string, list<Category>> $versions */
        $versions = $this->queryBus->ask(new FindVersionsOfCategoriesQuery(array_values($originals)));

        // A category has no status: online as soon as it exists.
        return array_map(
            static fn (array $family): array => array_map(
                static fn (Category $version): TranslationVersion => new TranslationVersion((string) $version->id, $version->locale->value(), $version->name, true, false),
                $family,
            ),
            $versions,
        );
    }
}
