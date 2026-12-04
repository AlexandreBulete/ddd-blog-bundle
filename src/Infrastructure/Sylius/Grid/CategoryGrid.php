<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\CategoryResource;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddSyliusBundle\Grid\ChecksField;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use AlexandreBulete\DddSyliusBundle\Grid\TranslationsField;
use Sylius\Bundle\GridBundle\Builder\Action\CreateAction;
use Sylius\Bundle\GridBundle\Builder\Action\DeleteAction;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Filter\StringFilter;
use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Bundle\GridBundle\Grid\ResourceAwareGridInterface;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

class CategoryGrid extends AbstractGrid implements ResourceAwareGridInterface
{
    /**
     * @param list<int> $limits
     */
    public function __construct(
        private readonly array $limits,
        private readonly ?LocalesInterface $locales = null,
    ) {}

    public static function getName(): string
    {
        return self::class;
    }

    public function buildGrid(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->setProvider(CategoryGridProvider::class)
            ->setLimits($this->limits)
            ->orderBy('name', 'asc')
            ->addFilter(StringFilter::create('name', ['name']))
            ->addField(StringField::create('name')->setLabel('blog.category.name')->setSortable(true))
        ;
        // Languages only where there is a choice of them: the originals by
        // default, each with a badge per other language.
        if ($this->locales?->isMultilingual() === true) {
            $gridBuilder
                ->addFilter(LocaleFilter::create($this->locales, 'blog.locale'))
                ->addField(StringField::create('locale')->setLabel('blog.locale')->setSortable(true))
                ->addField(TranslationsField::create('blog_admin_category_update'))
                // Its only checks are those of its translations.
                ->addField(ChecksField::create());
        }
        $gridBuilder
            ->addField(StringField::create('slug')->setLabel('blog.slug.label')->setSortable(true))
            ->addActionGroup(MainActionGroup::create(CreateAction::create()))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create(), DeleteAction::create()))
        ;
    }

    public function getResourceClass(): string
    {
        return CategoryResource::class;
    }
}
