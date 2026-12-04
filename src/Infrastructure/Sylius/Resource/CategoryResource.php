<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddBlogBundle\Application\Check\CategoryChecker;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Grid\CategoryGrid;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\State\Processor\CreateCategoryProcessor;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\State\Processor\DeleteCategoryProcessor;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\State\Processor\UpdateCategoryProcessor;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\State\Provider\CategoryItemProvider;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\Form\Type\CategoryType;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\Validator\UniqueSlug;
use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddSyliusBundle\Admin\Check\CheckedResourceInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\AdminRecordInterface;
use AlexandreBulete\DddSyliusBundle\Admin\View\StatusBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslatableResourceInterface;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Uid\AbstractUid;
use Symfony\Component\Validator\Constraints as Assert;

#[AsResource(
    alias: 'blog.category',
    section: 'admin',
    formType: CategoryType::class,
    templatesDir: '@SyliusAdminUi/crud',
    routePrefix: '/admin',
    driver: false,
    operations: [
        new Create(processor: CreateCategoryProcessor::class),
        new Update(provider: CategoryItemProvider::class, processor: UpdateCategoryProcessor::class),
        new Delete(provider: CategoryItemProvider::class, processor: DeleteCategoryProcessor::class),
        new Index(grid: CategoryGrid::class),
    ],
)]
#[UniqueSlug('category')]
final class CategoryResource implements ResourceInterface, AdminRecordInterface, TranslatableResourceInterface, CheckedResourceInterface
{
    /** The content's checks, for the list (filled by the grid provider). */
    public ?ContentChecks $checks = null;

    public function __construct(
        public ?AbstractUid $id = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: Category::NAME_MAX_LENGTH)]
        public ?string $name = null,
        #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'blog.slug.format')]
        public ?string $slug = null,
        #[Assert\Length(max: Category::DESCRIPTION_MAX_LENGTH)]
        public ?string $description = null,
        public ?string $publicUrl = null,
        public ?string $locale = null,
        // The translations card, when the site has several languages.
        /** @var list<TranslationVersion> */
        public array $versions = [],
        /** @var list<string> */
        public array $missingLocales = [],
        /**
         * The record in the site's other languages, for the list.
         *
         * @var list<TranslationBadge>
         */
        public array $translations = [],
    ) {}

    public function getId(): ?AbstractUid
    {
        return $this->id;
    }

    public function checkKind(): string
    {
        return CategoryChecker::KIND;
    }

    public function checkId(): ?string
    {
        return $this->id === null ? null : (string) $this->id;
    }

    public function translationSubjectId(): ?string
    {
        return $this->id === null ? null : (string) $this->id;
    }

    public function translationVersions(): array
    {
        return $this->versions;
    }

    public function missingLocales(): array
    {
        return $this->missingLocales;
    }

    public function adminLabel(): ?string
    {
        return $this->name;
    }

    public function adminStatus(): ?StatusBadge
    {
        return null;
    }

    public function adminPublicUrl(): ?string
    {
        return $this->publicUrl;
    }

    public static function fromModel(Category $category): self
    {
        return new self(
            id: $category->id->value(),
            name: $category->name,
            slug: $category->slug->value(),
            description: $category->description,
            locale: $category->locale->value(),
        );
    }
}
