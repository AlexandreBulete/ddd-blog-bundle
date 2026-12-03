<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Model\Tag;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;

/**
 * The `locale` columns default to the site's language, as the migration that
 * adds them does: a post, category or tag written before (or by code that
 * does not know languages yet) is in that language. The mapping cannot say
 * it, the language belongs to the application.
 */
#[AsDoctrineListener(event: Events::loadClassMetadata)]
final readonly class LocaleColumnDefault
{
    private const array CLASSES = [Post::class, Category::class, Tag::class];

    public function __construct(
        private string $defaultLocale,
    ) {}

    public function loadClassMetadata(LoadClassMetadataEventArgs $event): void
    {
        $metadata = $event->getClassMetadata();
        if (!in_array($metadata->getName(), self::CLASSES, true) || !isset($metadata->fieldMappings['locale'])) {
            return;
        }

        $mapping = $metadata->fieldMappings['locale'];
        $mapping->options = ['default' => $this->defaultLocale] + ($mapping->options ?? []);
    }
}
