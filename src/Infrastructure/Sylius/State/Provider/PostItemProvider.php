<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPost\FindPostQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPostVersions\FindPostVersionsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Model\PostStatus;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\PostResource;
use AlexandreBulete\DddBlogBundle\Infrastructure\Sylius\Resource\PostResourceFactory;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

final readonly class PostItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private PostResourceFactory $resources,
        private LocalesInterface $locales,
    ) {}

    public function provide(Operation $operation, Context $context): ?PostResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id');
        if ($id === null || $id === '') {
            return null;
        }

        /** @var Post $post */
        $post = $this->queryBus->ask(new FindPostQuery(PostId::fromString($id)));

        $resource = $this->resources->fromModel($post);
        if ($this->locales->isMultilingual()) {
            /** @var list<Post> $versions */
            $versions = $this->queryBus->ask(new FindPostVersionsQuery($post->id));
            $present = [];
            foreach ($versions as $version) {
                $present[] = $version->locale->value();
                $resource->versions[] = new TranslationVersion(
                    (string) $version->id,
                    $version->locale->value(),
                    $version->title,
                    $version->status === PostStatus::Published,
                    $version->id->equals($post->id),
                );
            }
            $resource->missingLocales = self::missing($this->locales, $present);
        }

        return $resource;
    }

    /**
     * @param list<string> $present
     *
     * @return list<string>
     */
    private static function missing(LocalesInterface $locales, array $present): array
    {
        $missing = [];
        foreach ($locales->enabled() as $locale) {
            if (!in_array($locale->value(), $present, true)) {
                $missing[] = $locale->value();
            }
        }

        return $missing;
    }
}
