<?php

declare(strict_types=1);

namespace AlexandreBulete\DddBlogBundle\Infrastructure\Doctrine\Migrations;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\LoggerInterface;

/**
 * Posts, categories and tags in languages. Expand-only: everything there is
 * gets the site's language, which stays the column's default, so code that
 * does not know languages keeps writing in it; an address becomes unique
 * within a language, which every existing row already satisfies.
 */
final class Version20261203100000 extends AbstractMigration
{
    public function __construct(
        Connection $connection,
        LoggerInterface $logger,
        private readonly string $defaultLocale = 'en',
    ) {
        parent::__construct($connection, $logger);
    }

    public function getDescription(): string
    {
        return 'Blog: a language for posts, categories and tags, and the original a translation points to.';
    }

    public function up(Schema $schema): void
    {
        foreach (['blog_post' => true, 'blog_category' => true, 'blog_tag' => false] as $name => $translatable) {
            $table = $schema->getTable($name);
            $table->addColumn('locale', Types::STRING, ['length' => 12, 'default' => $this->defaultLocale]);
            self::dropSlugUniqueness($table);
            $table->addUniqueIndex(['locale', 'slug'], 'uniq_' . $name . '_locale_slug');
            if ($translatable) {
                $table->addColumn('translation_of', Types::GUID, ['notnull' => false]);
                $table->addUniqueIndex(['translation_of', 'locale'], 'uniq_' . $name . '_translation');
            }
        }
    }

    public function down(Schema $schema): void
    {
        foreach (['blog_post' => true, 'blog_category' => true, 'blog_tag' => false] as $name => $translatable) {
            $table = $schema->getTable($name);
            if ($translatable) {
                $table->dropIndex('uniq_' . $name . '_translation');
                $table->dropColumn('translation_of');
            }
            $table->dropIndex('uniq_' . $name . '_locale_slug');
            $table->addUniqueIndex(['slug']);
            $table->dropColumn('locale');
        }
    }

    private static function dropSlugUniqueness(Table $table): void
    {
        foreach ($table->getIndexes() as $index) {
            if ($index->isUnique() && !$index->isPrimary() && $index->getColumns() === ['slug']) {
                $table->dropIndex($index->getName());
            }
        }
    }
}
