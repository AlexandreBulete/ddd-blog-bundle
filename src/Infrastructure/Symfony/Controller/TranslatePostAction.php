<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddBlogBundle\Application\Command\TranslatePost\TranslatePostCommand;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationStarter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Starts the version of a post in another language, from the edit screen,
 * then opens it: a draft to rewrite.
 */
final readonly class TranslatePostAction
{
    public const string ROUTE = 'blog_admin_post_translate';
    public const string CSRF_ID = 'blog_post_translate';

    public function __construct(
        private CommandBusInterface $commandBus,
        private TranslationStarter $starter,
    ) {}

    #[Route(path: '/admin/posts/{id}/translate/{locale}', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(Request $request, string $id, string $locale): RedirectResponse
    {
        return $this->starter->start($request, self::CSRF_ID, 'blog_admin_post_update', $id, $locale, function () use ($id, $locale): string {
            /** @var Post $translation */
            $translation = $this->commandBus->dispatch(new TranslatePostCommand(PostId::fromString($id), LocaleVO::fromString($locale)));

            return (string) $translation->id;
        });
    }
}
