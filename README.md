# PR CMS

A small website CMS for [Filament](https://filamentphp.com) v5, for any front end that lives in the same Laravel app:

- **Pages**, nested and built from content blocks (heading, text, image, button)
- **News posts**, which can be drafted or scheduled
- **Documents**, uploaded and grouped by category
- **Links**

The package provides the admin screens, the models and Blade components for page blocks and an admin bar. Routes, layouts and page templates belong to each website, so they stay in the host app.

## Installation

The package isn't on Packagist, so add the repository to the app's `composer.json` first:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/adamjmarshall/pr-cms" }
]
```

```bash
composer require adamjmarshall/pr-cms:dev-main
php artisan migrate
```

Every table is prefixed with `cms_`, so they don't clash with the app's own.

Register the plugin on a panel. A separate panel keeps website editors away from the rest of the app, but an existing one works too:

```php
use AdamMarshall\FilamentCms\FilamentCmsPlugin;

$panel->plugins([
    FilamentCmsPlugin::make(),
]);
```

The package doesn't decide who can open the panel; do that in `canAccessPanel()` on the app's user model.

## Configuration

```bash
php artisan vendor:publish --tag=filament-cms-config
```

| Key | Default | |
| --- | --- | --- |
| `disk` | `cms` | Where images and documents are uploaded. Add it to `config/filesystems.php`; it must be publicly readable. |
| `permissions` | `Manage Website Pages`, `… News`, `… Documents`, `… Links` | Checked with `$user->can()`. Create permissions with these names, or change them to ones the app already has. |
| `reserved_slugs` | `[]` | Slugs pages can't use because the website has its own routes there. |
| `document_route` | `null` | Name of the website's route for opening a document. See [Document links](#document-links). |

## Previews

Editors can get a **Preview** button when creating or editing a page or news post. It opens a new tab showing the form as it stands, including unsaved changes, whether the content is a draft, scheduled or already live. Nothing is saved to the page or post and visitors never see it.

Templates belong to the website, so each button only appears once the plugin knows how to render that type of content:

```php
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;

FilamentCmsPlugin::make()
    ->previewPagesUsing(fn (Page $page) => view('site.page', ['page' => $page]))
    ->previewNewsPostsUsing(function (NewsPost $post) {
        $post->published_at ??= now(); // Drafts have no date, which the template may expect.

        return view('site.news.show', ['post' => $post]);
    }),
```

Return whatever the website's own controller would, and load the same relations. Bear in mind that `published_at` is empty on drafts, and that content being created has no `id` yet.

- The form has to be valid first, as it does for saving.
- New images are uploaded to the disk when previewing, even if the content is never saved.
- Previews are kept in the app's cache for an hour, and only the editor who made one can open it.

## Building the website

Query the models from the app's own controllers. `published()` leaves out drafts and anything scheduled for later:

```php
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;

$page = Page::query()->published()->where('slug', $slug)->firstOrFail();
$news = NewsPost::query()->published()->latest('published_at')->paginate(10);
```

Render a page's blocks with:

```blade
<x-filament-cms::blocks :blocks="$page->content" />
```

Uploaded images are stored as paths on the disk: `Storage::disk('cms')->url($page->image)`. For documents, use the permanent links below instead.

### Document links

A file's address on the disk changes whenever it's replaced. Each document also has a `slug`, which is chosen when it's created and then stays the same when it's renamed or given a new file. Add a route for it, so links can be shared:

```php
Route::get('documents/{slug}', fn (string $slug) => Document::query()->where('slug', $slug)->firstOrFail()->response())
    ->name('documents.show');
```

Set `document_route` in the config to the route's name (`documents.show` here). Editors can then copy each document's link from the CMS, and `$document->url()` returns it for use in templates.

`response()` sends the current file through the app, so visitors never see the disk's address.

### Custom blocks

A website can add its own blocks to the page editor, such as a table filled from the app's data:

```php
use Filament\Forms\Components\Builder\Block;

FilamentCmsPlugin::make()
    ->pageBlocks(fn () => [
        Block::make('opening_times')->schema([/* any form fields */]),
    ]),
```

Put the view for it at `resources/views/vendor/filament-cms/blocks/opening_times.blade.php`, named after the block. The block's fields are in `$data`. If it uses Tailwind classes, add that folder as a `@source` too. A block with no view is left off the page.

### Admin bar

Editors who are signed in can get a bar across the top of the website, with buttons to open the CMS, edit or copy what they're looking at, and log out. Add it at the start of the layout's `<body>`:

```blade
<x-filament-cms::admin-bar :editing="$editing" />
```

`editing` is the page or news post on screen. On a list, such as the news page, pass the model's class (`NewsPost::class`) to link to that section of the CMS. Leave it empty for anything else, and only the other buttons are shown.

- Only people who can open the panel and manage at least one type of content see it, and only with the buttons they have permission for.
- Copies are saved as drafts, and open ready to edit.
- It's left out of previews.
- The website has to share the panel's session, so it needs to be on the same domain or have `SESSION_DOMAIN` cover both.

### Styling

The admin bar and blocks use Tailwind 4, and the blocks take their colours from the website's theme. In its stylesheet, point Tailwind at the package and define the brand colours:

```css
@source '../../vendor/adamjmarshall/pr-cms/resources/views';

@theme {
    --color-brand-700: #5b090d; /* headings, links and buttons */
    --color-brand-800: #450709; /* button hover */
}
```

To change the markup, publish the views with `php artisan vendor:publish --tag=filament-cms-views` and edit the copies in `resources/views/vendor/filament-cms`.

## Testing

```bash
composer install
composer test
```
