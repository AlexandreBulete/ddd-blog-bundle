<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddBlogBundle\Application\Query\FindCategory\FindCategoryQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindCategoryVersions\FindCategoryVersionsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\CategoryResource;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

final readonly class CategoryItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private PublicPages $pages,
        private LocalesInterface $locales,
    ) {}

    public function provide(Operation $operation, Context $context): ?CategoryResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id');
        if ($id === null || $id === '') {
            return null;
        }

        /** @var Category $category */
        $category = $this->queryBus->ask(new FindCategoryQuery(CategoryId::fromString($id)));
        $resource = CategoryResource::fromModel($category);
        $resource->publicUrl = $this->pages->url('category', $category->slug->value(), $category->locale->value());
        if ($this->locales->isMultilingual()) {
            /** @var list<Category> $versions */
            $versions = $this->queryBus->ask(new FindCategoryVersionsQuery($category->id));
            $present = [];
            foreach ($versions as $version) {
                $present[] = $version->locale->value();
                // A category has no status: online as soon as it exists.
                $resource->versions[] = new TranslationVersion((string) $version->id, $version->locale->value(), $version->name, true, $version->id->equals($category->id));
            }
            foreach ($this->locales->enabled() as $locale) {
                if (!in_array($locale->value(), $present, true)) {
                    $resource->missingLocales[] = $locale->value();
                }
            }
        }

        return $resource;
    }
}
