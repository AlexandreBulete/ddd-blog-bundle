<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Symfony;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Where the public sees a post or a category, when the application says so
 * (`blog.public_routes`): the back office links to it and shows the address
 * before the slug field.
 */
final readonly class PublicPages
{
    private const string PLACEHOLDER = 'slug-placeholder';

    /**
     * @param array{post?: ?string, category?: ?string} $routes
     */
    public function __construct(
        private UrlGeneratorInterface $urls,
        private array $routes = [],
        private ?LocalesInterface $locales = null,
    ) {}

    public function url(string $kind, string $slug, ?string $locale = null): ?string
    {
        $route = $this->routes[$kind] ?? null;
        if ($route === null) {
            return null;
        }
        $parameters = ['slug' => $slug];
        // One language: no `_locale`, which would end up in the query string.
        if ($locale !== null && $this->locales?->isMultilingual() === true) {
            $parameters['_locale'] = $locale;
        }

        return $this->urls->generate($route, $parameters);
    }

    /**
     * The address up to the slug: `/blog/`.
     */
    public function prefix(string $kind, ?string $locale = null): ?string
    {
        $url = $this->url($kind, self::PLACEHOLDER, $locale);
        if ($url === null || !str_ends_with($url, self::PLACEHOLDER)) {
            return null;
        }

        return substr($url, 0, -\strlen(self::PLACEHOLDER));
    }
}
