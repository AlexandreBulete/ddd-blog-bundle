<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddBlogBundle\Application\Command\TranslateCategory\TranslateCategoryCommand;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationStarter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Starts the version of a category in another language, from the edit
 * screen, then opens it, to rename.
 */
final readonly class TranslateCategoryAction
{
    public const string ROUTE = 'blog_admin_category_translate';
    public const string CSRF_ID = 'blog_category_translate';

    public function __construct(
        private CommandBusInterface $commandBus,
        private TranslationStarter $starter,
    ) {}

    #[Route(path: '/admin/categories/{id}/translate/{locale}', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(Request $request, string $id, string $locale): RedirectResponse
    {
        return $this->starter->start($request, self::CSRF_ID, 'blog_admin_category_update', $id, $locale, function () use ($id, $locale): string {
            /** @var Category $translation */
            $translation = $this->commandBus->dispatch(new TranslateCategoryCommand(CategoryId::fromString($id), LocaleVO::fromString($locale)));

            return (string) $translation->id;
        });
    }
}
