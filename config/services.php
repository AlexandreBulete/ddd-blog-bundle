<?php

declare(strict_types=1);

use AlexandreBulete\DddBlogBundle\Application\Check\PostChecker;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Model\Tag;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\Repository\TagRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\Service\DomainEventPublisherInterface;
use AlexandreBulete\DddBlogBundle\Domain\Service\SlugGeneratorInterface;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\DoctrineCategoryRepository;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\DoctrinePostRepository;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\DoctrineTagRepository;
use AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\ImmediateEventPublisher;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddBlogBundle\Infrastructure\Text\AsciiSlugGenerator;
use AlexandreBulete\DddDoctrineBridge\Locale\LocaleColumnDefault;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;

return static function (ContainerConfigurator $container): void {
    $src = dirname(__DIR__) . '/src';
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddBlogBundle\\', $src . '/')
        ->exclude([
            // Aggregates and value objects are never services.
            $src . '/Domain',
            $src . '/DddBlogBundle.php',
            // Doctrine instantiates types itself; index rows are never services.
            $src . '/Infrastructure/Doctrine/Type',
            $src . '/Infrastructure/Doctrine/Index',
            $src . '/Infrastructure/Doctrine/Mapping',
            $src . '/Infrastructure/Doctrine/IndexMapping',
            // Conditional: services_migrations.php, services_admin.php, services_media.php.
            $src . '/Infrastructure/Media',
            $src . '/Infrastructure/Doctrine/Migrations',
            $src . '/Infrastructure/Sylius',
            $src . '/Infrastructure/Symfony/Form',
            $src . '/Infrastructure/Symfony/Controller',
        ]);

    // ── Ports → adapters ────────────────────────────────────────────────────
    $services->get(PublicPages::class)->arg('$routes', param('blog.public_routes'));
    $services->get(PostChecker::class)->arg('$minWords', param('blog.checks.post_min_words'));
    $services->set('ddd_blog.locale_column_default', LocaleColumnDefault::class)
        ->args(['%kernel.default_locale%', [Post::class, Category::class, Tag::class]])
        ->tag('doctrine.event_listener', ['event' => 'loadClassMetadata']);

    // Rebind any of these to change behaviour without touching the bundle
    // (an outbox-backed publisher, a slugger that keeps Unicode…).
    $services->alias(PostRepositoryInterface::class, DoctrinePostRepository::class);
    $services->alias(CategoryRepositoryInterface::class, DoctrineCategoryRepository::class);
    $services->alias(TagRepositoryInterface::class, DoctrineTagRepository::class);
    $services->alias(DomainEventPublisherInterface::class, ImmediateEventPublisher::class);
    $services->alias(SlugGeneratorInterface::class, AsciiSlugGenerator::class);
};
