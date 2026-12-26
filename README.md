# PR CMS

A small website CMS for [Filament](https://filamentphp.com) v5, for any front end that lives in the same Laravel app:

- **Pages**, nested and built from content blocks (heading, text, image, button)
- **News posts**, which can be drafted or scheduled
- **Documents**, uploaded and grouped by category
- **Links**
- **Enquiry forms**, for websites that turn them on
- **Menus, site details, notices and redirects**, each for websites that turn them on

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
| `permissions` | `Manage Website Pages`, `… News`, `… Documents`, `… Links`, `… Enquiries`, `… Settings` | Checked with `$user->can()`. Create permissions with these names, or change them to ones the app already has. |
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

### Enquiry forms

Forms that editors build in the CMS and add to pages. A form has one or more enquiry types, and the questions change with the type a visitor chooses. They're off by default, and turning them on is the only thing that adds their menu items, page block, route and scheduled task:

```php
FilamentCmsPlugin::make()
    ->forms(),
```

The website also needs:

- **The `Manage Website Enquiries` permission.** It covers reading and deleting enquiries and editing forms, because whoever edits a form decides who is emailed people's details. Page editors can put a form on a page without it.
- **Laravel's scheduler running** (`php artisan schedule:run` every minute), or old enquiries won't be deleted.
- **Mail set up**, with a real `MAIL_FROM_ADDRESS`. Emails are sent while the visitor waits, so no queue worker is needed.
- **Trusted proxies set up** if it's behind a load balancer or Cloudflare. Otherwise all visitors look like one connection and share the same limit on enquiries.
- **Pages with a form left out of any full-page cache**, because each visitor's copy has its own security token, answers and errors.

How it works:

- **Emails:** each enquiry type has its own address, which editors fill in. Every enquiry is saved, but it isn't emailed to anyone while its type has no address. The Forms list shows which types those are. Replying to an email writes to the sender. If the mail server fails, the enquiry is still saved, the error is reported, and the CMS shows "Not emailed".
- **Keeping enquiries:** each form has a number of months to keep its enquiries, 12 unless changed. A daily task deletes older ones. A form can't be deleted while it still has enquiries.
- **Spam:** a hidden field catches bots, and each connection can send 5 enquiries every 10 minutes. No outside service is involved.
- **Edits to a form** don't change enquiries already sent, which keep the wording people saw.
- **JavaScript** isn't used. Questions are shown and hidden with CSS, and very old browsers show them all. Answers to questions that don't apply are ignored.

To put a form in a template rather than a page, use its id or model: `<x-filament-cms::enquiry-form :form="$form" />`.

Links can open a form with a type already chosen, using the type's name in lower case with hyphens: `/group-bookings?enquiry=school-visit#enquiry-form-1`, where `1` is the form's id. That stops working if the type is renamed, and falls back to the first type.

A website can create a form in a seeder or migration. Give types a `key` if questions refer to them. `name` and `email` questions are needed exactly once each, and the other kinds are in `Form::KINDS`:

```php
use AdamMarshall\FilamentCms\Models\Form;

Form::create([
    'name' => 'Group and site bookings',
    'types_label' => 'What are you planning?',
    'types' => [
        ['key' => 'group', 'label' => 'Group visit'], // Editors fill in the email address.
        ['key' => 'rally', 'label' => 'Caravan rally'],
    ],
    'questions' => [
        ['kind' => 'name', 'label' => 'Name'],
        ['kind' => 'email', 'label' => 'Email'],
        ['kind' => 'date', 'label' => 'First day', 'types' => ['rally'], 'required' => true],
        ['kind' => 'select', 'label' => 'Journey', 'types' => ['group'], 'options' => ['Return', 'Single', 'Not sure yet']],
        ['kind' => 'textarea', 'label' => 'Anything else?'], // Asked for every type, and marked as optional.
    ],
]);
```

The markup uses Tailwind like the other blocks, and has classes to style it with instead: `cms-form`, `cms-form-types`, `cms-form-type`, `cms-form-fields`, `cms-form-field` (with `data-kind` for the kind of question), `cms-form-field-invalid`, `cms-form-control`, `cms-form-checkbox`, `cms-form-optional`, `cms-form-help`, `cms-form-error`, `cms-form-problems`, `cms-form-note`, `cms-form-button` and `cms-form-sent`. For bigger changes, publish the views and edit `enquiry-form.blade.php`. The rules that hide questions are in a `<style>` tag, which uses Vite's CSP nonce if there is one.

### Menus, site details, notices and redirects

Four separate features, all off by default. Turning one on is the only thing that adds its menu item or changes how the website behaves:

```php
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Page;

FilamentCmsPlugin::make()
    ->pageUrlsUsing(fn (Page $page) => route('pages.show', $page->slug))
    ->menus(
        ['header' => 'Header', 'footer' => 'Footer'],
        routes: ['calendar' => 'Running dates', 'news.index' => 'News'],
    )
    ->siteDetails()
    ->notices()
    ->redirects(), // Also needs middleware: see Redirects.
```

- They share one permission, `Manage Website Settings`, which the app has to create. A published config from before it was added still works; add a `settings` key to `permissions` to change the name.
- `pageUrlsUsing()` says where the website shows a page. Without it, menus can't link to pages, and changing a page's slug adds no redirect. It can use `$page->parent` if addresses are nested.
- The website reads these settings from the plugin, so the panel provider must be registered in the same app. If several panels have the plugin, the first is used.

#### Menus

The first argument lists the website's menu locations, as a key for templates and a name for editors. Keep the keys the same once they're in use, as menus are saved under them. `routes` lists the website's own pages that aren't in the CMS, by route name. They can't need parameters.

`Menu::items()` returns a menu ready to use. Each item has a `label`, a `url` and `children`, which is a collection of the same:

```blade
@foreach (\AdamMarshall\FilamentCms\Models\Menu::items('header') as $item)
    @if ($item->url)
        <a href="{{ $item->url }}">{{ $item->label }}</a>
    @else
        <span>{{ $item->label }}</span>
    @endif

    @foreach ($item->children as $child)
        <a href="{{ $child->url }}">{{ $child->label }}</a>
    @endforeach
@endforeach
```

- Editors can link an item to a page, one of the routes or any address, and put one level of items beneath it. An item at the top can also be a heading, which has no link: its `url` is null.
- Links to pages that are unpublished, scheduled or deleted are left out, along with everything beneath them. So are routes that no longer exist, and headings with nothing beneath them.
- An item with no label uses its page's title.
- A menu nobody has filled in is empty. A location the plugin doesn't list throws an exception.
- Each call queries the database, so keep the result if a layout uses a menu twice.

This is separate from the `show_in_menu` field on pages, which is for websites that build a menu from the page tree. It still works, and has no effect on these menus.

#### Site details

`SiteDetails::current()` has the `phone`, `email`, `address` and `social_links`. Anything not filled in is null, and `social_links` is an empty array:

```blade
@php($site = \AdamMarshall\FilamentCms\Models\SiteDetails::current())

<p>{!! nl2br(e($site->address)) !!}</p>

@if ($site->phone)
    <a href="{{ $site->phoneUrl() }}">{{ $site->phone }}</a>
@endif

@foreach ($site->social_links as $link)
    <a href="{{ $link['url'] }}">{{ $link['name'] }}</a>
@endforeach
```

#### Notices

Short messages for a bar across the top of the website, each with an optional link and the dates and times to show it between. Editors enter those in UK time, whatever the app's timezone is. `Notice::current()` is the one to show now, or null:

```blade
@if ($notice = \AdamMarshall\FilamentCms\Models\Notice::current())
    <p>
        {{ $notice->message }}
        @if ($notice->link_url)
            <a href="{{ $notice->link_url }}">{{ $notice->link_label }}</a>
        @endif
    </p>
@endif
```

If several overlap, it's the one that started most recently. A full-page cache would keep a notice up after it ends, so keep its lifetime short.

#### Redirects

Turning redirects on adds the screen for managing them. To apply them, add the middleware in `bootstrap/app.php` as well. It has to be global, because addresses with no route don't reach route middleware:

```php
use AdamMarshall\FilamentCms\Http\Middleware\HandleRedirects;

->withMiddleware(function (Middleware $middleware) {
    $middleware->append(HandleRedirects::class);
})
```

- **Pages that exist always win.** A redirect is only looked up once the website has answered "not found", so the website must return a 404 for pages that are missing or unpublished.
- **Matching:** the whole path is compared, ignoring capitals, a slash at the end, the domain and anything after a `?`. Old addresses can't include a `?` or wildcards. What visitors had after the `?` is passed on, unless the new address has its own.
- **Types:** permanent (301) or temporary (302). Browsers are told to remember permanent ones for an hour, so they can be changed.
- **Loops** can't be saved, however many redirects they go through. If one gets in another way, it isn't followed.
- **When a page moves:** changing a published page's slug or parent adds a permanent redirect from its old address, and from those of published pages beneath it if they change too. Redirects to the old address are pointed at the new one, and any redirect away from the new address is deleted. This also happens when code saves a page, but not with bulk updates, which don't fire model events.

**Importing a list:** use "Import a list" on the Redirects screen, with a CSV file or cells pasted from a spreadsheet. Each line has the old address, the new address and, optionally, `permanent` or `temporary` (or a status such as `302`). Without a type it's permanent. Column headings are optional, and old addresses can be full ones from the previous website:

```csv
Old address,New address,Type
https://www.example.com/about-us/,/about
/summer-offer/,/whats-on,temporary
```

Old addresses that already have a redirect are updated. Lines with a problem are skipped and listed with the reason, and the rest are still imported. A seeder can do the same with `RedirectImport::run($csv)` in `AdamMarshall\FilamentCms\Support`, which returns the numbers `created` and `updated` and the lines `skipped`.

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
