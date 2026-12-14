# ddd-blog-bundle

Blogging as a reusable DDD Bounded Context for Symfony: posts written in
Markdown, filed under categories and tags, published now or scheduled, with a
Sylius back office.

The bundle owns the use cases, their persistence, their schema and the back
office. The public side — routes, templates, URLs — belongs to the
application, which asks the public queries and prints the result.

## Installation

```bash
composer require alexandrebulete/ddd-blog-bundle
```

The Flex recipe registers the bundle and imports its back-office routes
(`config/routes/blog.yaml`: starting a translation). Its tables (`blog_*`)
come with its own migrations: `bin/console doctrine:migrations:migrate`,
nothing to diff.

Requires ddd-foundation, ddd-symfony-bundle, ddd-doctrine-bundle and
ddd-sylius-bundle.

## Model

| Aggregate | Holds |
|---|---|
| `Post` | title, slug, excerpt, Markdown body, author id, status, publication date, featured, category ids, tag ids, visual id |
| `Category` | name, slug, description — flat, no hierarchy |
| `Tag` | name, slug — created the first time a post is tagged with it |

Each of them is in one language (`locale`).

- **Several categories per post**, in the order given: the first is the main
  one, for a theme that shows a single category.
- **Scheduling is a date, not a job.** A post published with a date ahead is
  scheduled; it becomes visible when the date passes, with nothing to run.
  Public reads always ask "visible now?" (`Post::isVisibleAt()`).
- **Author** is an identifier from the application's identity context (an IAM
  user id), with no foreign key: the blog does not know who users are.
- **Visual** is an identifier of a picture kept elsewhere (a media library),
  with no foreign key either.
- A published post cannot be emptied or deleted (unpublish or archive first);
  a category or tag still carried by posts cannot be removed.

## Languages

One record per language, as in ddd-page-bundle: a translation is another
post (or category) in another language, pointing to its original
(`translationOf`), with its own address, status and publication date.

- **Addresses are unique within a language**: `/blog/x` and `/en/blog/x` may
  share their slug.
- `TranslatePost` starts a **draft** copy in a language the site is written
  in (`LocalesInterface`), one per language. It is filed under the versions,
  in that language, of the original's categories — a category not translated
  yet is translated with it, under its original name until renamed, unless
  an unrelated category of that language holds its address — and has **no
  tags**: a keyword is typed in its own language.
- **Categories** translate (`TranslateCategory`), **tags** do not: a tag
  belongs to the language of the posts it was typed on.
- An original with translations cannot be deleted before them.
- Public queries take an optional `locale`, the site's default otherwise.
  `FindPublishedPostVersions` lists the languages a reader can switch to;
  "read also" stays in the post's language.
- In the back office, with several languages (ddd-sylius-bundle): grids of
  posts and categories list the default language unless filtered, with a
  badge per other language (online, offline, copy not translated yet,
  missing); forms show the language being edited and carry a translations
  card.

The migration gives existing rows the site's default language
(`%kernel.default_locale%`), which stays the column's default.

## Use cases

Commands: `DraftPost`, `RetitlePost`, `ChangePostSlug`, `RewritePost`,
`CategorizePost`, `TagPost`, `PublishPost` (now or `publishAt`),
`UnpublishPost`, `ArchivePost`, `FeaturePost`, `UnfeaturePost`,
`ChangePostVisual`, `TranslatePost`, `DeletePost`;
`CreateCategory`, `RenameCategory`, `DescribeCategory`, `ChangeCategorySlug`,
`TranslateCategory`, `RemoveCategory`; `RenameTag`, `RemoveTag`.

Back-office queries: `FindPosts`, `FindPost`, `FindPostVersions`,
`FindCategories`, `FindCategory`, `FindTags`, `FindTag`.

Public queries (`#[PublicAccess]`, open to any visitor, signed in or not):

| Query | For |
|---|---|
| `FindPublishedPosts` | a listing: all, by category, by tag, featured, matching a search — paginated, most recent first |
| `FindPublishedPost` | one post by slug; a draft or a scheduled post is *not found* |
| `FindRelatedPosts` | "read also": sharing the most categories and tags, topped up with the latest |
| `FindPublishedCategories` | the categories holding visible posts, with their count, by name: a category menu that never leads to an empty page |
| `FindPublishedPostVersions`, `FindCategoryVersions` | the languages of a post or category, for a language switch and `hreflang` |
| `FindCategoryBySlug`, `FindTagBySlug` | resolve a URL segment (404 when unknown) |
| `FindCategoriesByIds`, `FindTagsByIds` | the categories and tags of a post, in its order |

Every other use case is a permission (`blog.draft_post`, `blog.find_posts`…),
granted through roles by an IAM.

## Rendering

```twig
{{ post.body|blog_markdown }}

{% for entry in blog_toc(post.body) %}
    <a href="#{{ entry.anchor }}" class="toc-{{ entry.level }}">{{ entry.title }}</a>
{% endfor %}

{{ post.readingTime }} min
```

`blog_markdown` is CommonMark + GitHub Flavored Markdown. Raw HTML is escaped
and unsafe links dropped: an author writes Markdown, not HTML, and the output
prints as is. `h2`/`h3` get ids, which `blog_toc()` links to.

## Visuals

With [alexandrebulete/ddd-media-bundle](https://github.com/AlexandreBulete/ddd-media-bundle)
installed, the post form gets a picture field and the grid a thumbnail; the
picture goes to the media library, and the post keeps its id. Without it,
posts have no picture field — everything else is the same.

```twig
{% set visual = media(post.visual) %}
{% if visual %}
    <img src="{{ media_url(visual, 'post_banner') }}" alt="{{ visual.alt }}">
{% endif %}
```

`post_banner` stands for any LiipImagine filter set the application
declares. A picture sent from a post's form belongs to that post: replacing
it, taking it off or deleting the post takes it out of the library, unless
something else shows it. The library refuses to delete a picture still
heading a post.

## Configuration

```yaml
blog:
    admin:
        enabled: true          # Sylius screens; false for a headless setup
        grid_limits: [20, 50, 100]
    checks:
        post_min_words: 300    # below it, a post's text is to review
    public_routes:             # routes taking a `slug`; the back office prefixes
        post: blog_post        # the slug field with the address and links to
        category: blog_category # the published page. Unset: neither.
```

## Checks

What a content lacks, as explicit checks (`FindContentChecksQuery` from
`ddd-foundation`, shown by `ddd-sylius-bundle` in the edition screen and as a
"7/9" column in the lists):

- **Posts** (`PostChecker`, kind `blog.post`): the text (length, a text
  alternative on every picture, a link to another page of the site), filed
  under at least one category, and on a site in several languages its
  translations (a version in each language, translated, online when the
  original is).
- **Categories** (`CategoryChecker`, kind `blog.category`): their
  translations only, renamed in their language.

## MCP tools

An MCP client (Claude, through [ddd-mcp-bundle](https://github.com/AlexandreBulete/ddd-mcp-bundle))
writes the blog: `list_posts`, `list_categories`, `get_post`, `post_checks`,
`create_post`, `write_post` (title, excerpt, text, categories, tags, address),
`translate_post`, `publish_post` (now or at a date), `unpublish_post`. A post
stays a draft until published; changing a live post needs the permission to
publish it. The tools load only when ddd-mcp-bundle is installed (`composer
require alexandrebulete/ddd-mcp-bundle`); they call the use cases through the
buses, so an agent can do exactly what its role may, nothing more.


## Seams

Ports bound in `config/services.php`, to rebind in the application:

| Port | Default | Rebind for |
|---|---|---|
| `DomainEventPublisherInterface` | `ImmediateEventPublisher` (in-process, in the transaction) | an outbox, for delivery outside the process |
| `SlugGeneratorInterface` | `AsciiSlugGenerator` (Symfony slugger) | slugs keeping Unicode |
| `PostRepositoryInterface`… | Doctrine | another storage |

## Persistence

A post keeps its category and tag ids in its own row (JSON), read and written
whole with it. Two index tables, `blog_post_category` and `blog_post_tag`,
are rewritten from it on every save, in the same transaction: filtering
by category or tag is an indexed `EXISTS`, portable to PostgreSQL, MySQL and
SQLite.

A third, `blog_post_search`, holds each post's title and text as a search
looks them up: lowercase ASCII, punctuation as spaces. `search` on
`FindPublishedPosts` finds the posts where every word (two letters or more)
appears, accents and case aside — "ete" finds "Été" — those with every word
in the title first; a search without such a word finds nothing. A `LIKE` per word: right for a blog's hundreds of posts,
not for a search engine's millions.

## Development

```bash
composer qa    # phpstan (max, strict) + deptrac + phpunit
```

Integration tests run on SQLite in memory, or on the database given by
`DDD_TEST_DATABASE_URL` (CI: PostgreSQL, MySQL, SQLite).

## License

MIT
