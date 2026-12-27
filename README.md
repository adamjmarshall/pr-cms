# PR CMS

A small website CMS for [Filament](https://filamentphp.com) v5, for any front end that lives in the same Laravel app:

- **Pages**, nested and built from content blocks (heading, text, image, button)
- **News posts**, which can be drafted or scheduled, with [richer posts](#richer-news) for websites that turn them on
- **Documents**, uploaded and grouped by category
- **Links**
- **Images**, in an optional [shared library](#image-library)
- **Enquiry forms**, for websites that turn them on
- **[Section blocks](#section-blocks)** for designed pages, such as a hero, cards and questions, for websites that turn them on
- **[Reusable text](#reusable-text)**, written once and shown on many pages, for websites that turn it on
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

A website's own models can be previewed too. Give the model a policy, add `PreviewAction::make()` to the header actions of its create and edit screens, and say how to show it:

```php
FilamentCmsPlugin::make()
    ->previewUsing(Event::class, fn (Event $event) => view('site.event', ['event' => $event])),
```

Only the model's fillable attributes are filled in, and nothing that saving would add.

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

Put the view for it at `resources/views/vendor/filament-cms/blocks/opening_times.blade.php`, named after the block. The block's fields are in `$data`. If it uses Tailwind classes, add that folder as a `@source` too. A block with no view is left off the page. News posts have the same blocks if [richer news](#richer-news) is on.

To have a background like the section blocks, wrap the view in `<x-filament-cms::section>`, described [below](#backgrounds-and-colours).

### Section blocks

Blocks for building designed pages. They're off until the website turns them on, and need the [image library](#image-library):

```php
FilamentCmsPlugin::make()
    ->imageLibrary()
    ->sectionBlocks(backgrounds: [
        'white' => 'White',
        'light' => 'Cream',
        'tinted' => 'Beige',
        'accent' => 'Yellow',
        'brand' => 'Dark red',
    ]),
```

`backgrounds` is what editors see when they choose a block's background, so name them after the website's colours. Any left out aren't offered. Without it, they have general names such as "Brand colour".

| Block | Name | Shows |
| --- | --- | --- |
| Hero | `hero` | The page's main heading with a photo beside, above or partly behind it, and buttons. One to a page, and not in news posts, where the title is the main heading. |
| Key facts | `key_facts` | Labels and values, in a strip or as large numbers. Values can be links, to make a strip of links. |
| Cards | `cards` | A photo, heading, price, text, facts and links each. Four styles, including one with no photos. |
| Photo with text | `photo_text` | A photo on the left or right of text, facts and buttons. |
| Price list | `price_list` | Items with descriptions and prices, as a list or in boxes. Without prices it suits a menu. Can have a photo beside it. |
| Questions | `questions` | Questions that open to show the answer. The first starts open. Can include [reusable text](#reusable-text). |
| Gallery | `gallery` | One photo shown whole, or several cropped to the same shape. |
| Numbered steps | `steps` | Steps in order, with an optional photo. |
| Button strip | `button_strip` | A heading and some words beside a button. |
| Contact box | `contact_box` | A phone number, email address and buttons in a coloured box. |

- They work without JavaScript.
- The image block is no longer offered to editors, because the gallery takes its place. Any already on a page still show and can be edited.
- Every block except the hero has an optional name for links. If it's `schools`, a link to `#schools` jumps to it.
- Links can be a full address, a page on the website (`/tea-rooms`), a place on a page (`#schools`), `mailto:` or `tel:`.

#### Showing them

The backgrounds are meant to reach the edges of the screen. Put the blocks outside any centred container and add `full-width`:

```blade
@unless ($page->hasHero())
    <h1>{{ $page->title }}</h1>
@endunless

<x-filament-cms::blocks :blocks="$page->content" full-width />
```

A hero shows the page's `<h1>`, so leave the template's own out when there is one, as above. With `full-width`:

- Each section block and custom block has the whole width to itself. The original blocks and the enquiry form are put in a centred column.
- A contact box straight after a questions block sits beside it on wide screens.

Without `full-width`, every block stays in the column it's put in, such as a news story, and backgrounds become rounded boxes. The layouts change with the width of the column rather than the screen.

#### Backgrounds and colours

Section blocks use these from the website's theme. Only the first two are needed by the original blocks:

```css
@theme {
    --color-brand-700: #5b090d;    /* brand background, and headings and buttons on the others */
    --color-brand-800: #450709;    /* button hover, and button text on the brand background */
    --color-brand-50: #faf5f1;     /* light background */
    --color-brand-100: #f3e9e3;    /* tinted background */
    --color-brand-accent: #fff3a0; /* accent background, and headings and buttons on the brand background */
    --font-heading: 'Berkshire Swash', serif; /* optional, if headings have their own font */
}
```

Keep `brand-700` dark, and the other three light enough to read `brand-700` on. Everything else uses the page's own font and text colour. Setting the variables on an element around the blocks changes their colours for one page, such as for a seasonal look.

Custom blocks can use the same backgrounds:

```blade
<x-filament-cms::section :background="$data['background'] ?? 'white'" heading="Running dates" intro="Steam and diesel" anchor="dates">
    ...
</x-filament-cms::section>
```

Everything is optional. Inside it, `var(--cms-heading)`, `var(--cms-line)`, `var(--cms-button)`, `var(--cms-button-hover)` and `var(--cms-button-text)` are colours that suit the background, as in `text-[color:var(--cms-heading)]`. For the editor's side, `AdamMarshall\FilamentCms\Filament\Blocks\BlockFields` has the fields these blocks share: `background()`, `anchor()`, `heading()`, `intro()`, `text()`, `links()`, `url()` and `facts()`. The matching parts for views are `<x-filament-cms::section.heading>`, `.text`, `.links` and `.facts`.

To change one block's markup, copy only its view from the package's `resources/views/blocks` to `resources/views/vendor/filament-cms/blocks`. Each also has a class to style it by, such as `cms-hero` or `cms-photo-text`.

### Using the blocks in another form

`ContentBuilder` is the block field that pages and [richer news](#richer-news) use, with every block that's turned on:

```php
use AdamMarshall\FilamentCms\Filament\Forms\ContentBuilder;

ContentBuilder::make('content')->exceptBlocks(['hero'])
```

Store it in a nullable `json` or `longText` column with an `array` cast, and show it with `<x-filament-cms::blocks>`. `exceptBlocks()` leaves blocks out by name. Don't leave out one that saved content already has, or it's removed the next time that's saved. If it's a model of the website's own, list it in `imageLibrary(usedIn: [...])` and `reusableText(usedIn: [...])`.

### Reusable text

Text that's written once and shown on many pages, such as terms and common questions. Changing it changes it everywhere. It's off until the website turns it on:

```php
FilamentCmsPlugin::make()
    ->reusableText(usedIn: [Event::class]),
```

It adds a **Reusable text** screen, and a `reusable_text` block that shows a text with or without its title. If the section blocks are on too, a questions block can mix reusable text with questions written there, using the title as the question.

- Editors are shown where each text is used, and it can't be deleted while it's in use, including on drafts.
- `usedIn` lists the website's own models whose content can include it. Pages and news posts always are. A form for any other model throws an exception, as a reminder to add it.
- It uses the permission for pages. News editors can put reusable text in a post, but not change it. To change this, register the app's own policy for `AdamMarshall\FilamentCms\Models\ReusableText` with `Gate::policy()`.
- Its **note for editors** is never shown on the website. It tells apart texts with the same title.

In a website's own form or block, choose one with `ReusableTextSelect::make()`. Its value is the text's ID, and has to be stored inside a `json` column under its own name, `reusable_text`, because that's what the CMS looks for.

### Image library

An optional library of images that are uploaded once and reused. Each has alt text (or is marked decorative), an optional category, caption and credit, and a focal point to keep in view when it's cropped. It's off until the website turns it on:

```php
FilamentCmsPlugin::make()
    ->imageLibrary(usedIn: [Event::class, Station::class]),
```

Images can't be deleted while they're in use, and editors are shown where that is. `usedIn` lists the website's own models that have an image picker, so they're searched too. Pages and news posts always are. A picker in a form for any other model throws an exception, as a reminder to add it.

There's no permission for the library: anyone who can manage pages or news can use it, including to delete images. Other editors don't get the picker's buttons. To change this, register the app's own policy for `AdamMarshall\FilamentCms\Models\Image` with `Gate::policy()`.

The existing image uploads on pages, news posts and the image block don't use the library. The [section blocks](#section-blocks) do.

#### Choosing an image

`ImagePicker` is a form field for choosing an image or uploading a new one. It works in page blocks, repeaters and any other form, with the usual methods such as `required()` and `label()`:

```php
use AdamMarshall\FilamentCms\Filament\Forms\ImagePicker;

ImagePicker::make('photo')->required()
```

Editors can change the alt text and caption for that one place. The value is an array, or null if there's no image:

```php
['library_image' => 12, 'alt' => null, 'caption' => 'Only used here']
```

On a model of its own, store it in a nullable `json` column with an `array` cast. Keep the value as it is, unencrypted, wherever it's stored: the library looks for `library_image` to find where images are used. If a form has no model, such as a settings page, nothing checks that its values end up in a model that's searched, so add that model to `usedIn`.

Package code that offers a picker should check `FilamentCmsPlugin::get()->hasImageLibrary()` first, as it can't be used when the library is off.

#### Showing an image

```blade
<x-filament-cms::image :image="$data['photo']" sizes="(min-width: 1024px) 50vw, 100vw" class="aspect-video w-full object-cover" />
```

| Attribute | Default | |
| --- | --- | --- |
| `image` | | What the picker saved, an image's ID or an `Image` model. Nothing is shown if it's empty or the image doesn't exist. |
| `sizes` | `100vw` | How wide the image is on screen, so the browser can choose the best copy. Always set it for images that aren't full width. |
| `alt` | | Replaces the alt text chosen by editors. Use `alt=""` if the same thing is said in text beside it. |
| `figure` | `false` | Wraps the image in a `<figure>` with its caption and credit. |
| `figure-class` | | Classes for the `<figure>`. |

Anything else, such as `class`, is added to the `<img>`. Its width, height and focal point (`object-position`) are set already, so cropping only needs `object-cover` and a shape. Images load lazily, so add `loading="eager" fetchpriority="high"` to one at the top of the page.

For other markup, use the same values directly:

```php
use AdamMarshall\FilamentCms\Images\SelectedImage;

$photo = SelectedImage::from($event->photo); // Null if there isn't one.

$photo->alt();
$photo->caption();
$photo->credit();
$photo->image->url(1200); // The smallest copy at least this wide, such as for a sharing image.
```

#### Sizes and uploads

JPEG, PNG and WebP images up to 10 MB and 60 megapixels can be uploaded. Smaller WebP copies are made on upload, up to 2400 pixels wide, and visitors are only sent those. This needs PHP's `gd` extension with WebP support, and `exif` for JPEGs. Without them, visitors are sent the original.

- PHP's `upload_max_filesize` and `post_max_size` must allow 10 MB.
- Very large photos need more memory while they're resized, up to about 500 MB for 60 megapixels. The limit is raised for that moment if PHP allows it.
- Replacing an image's file changes it everywhere it's used.

### Richer news

Off by default. Without it, news posts keep one text box and one photo. Turning it on is the only thing that adds these fields and the News Categories menu item:

```php
FilamentCmsPlugin::make()
    ->imageLibrary() // Needed for lead photos.
    ->richNews(),
```

| Post field | |
| --- | --- |
| Category | Required. Editors manage the list under News Categories, and can add one while writing a post. |
| Author | One line of text, such as "Matt, Station Master at Rowsley South". |
| Lead photo | From the [image library](#image-library), with its alt text, caption and focal point. Without the library, the ordinary photo upload stays. |
| Story | The same blocks as pages, including the website's own. |
| Film link | YouTube and Vimeo films can play on the page. Any other address is shown as a link. |
| Link to another website | For a story that's somewhere else. The website should send people straight there. |

There's no new permission: anyone who can manage news can manage categories and choose the lead story.

#### Showing a post

```blade
<p>{{ $post->category?->label() }} @if ($post->author) by {{ $post->author }} @endif</p>

<x-filament-cms::image :image="$post->leadPhoto()" figure loading="eager" />

@if ($contents = $post->inThisIssue())
    <nav aria-label="In this issue">
        @foreach ($contents as $heading)
            <a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a>
        @endforeach
    </nav>
@endif

<x-filament-cms::blocks :blocks="$post->contentBlocks()" />

<x-filament-cms::film :url="$post->film_url" :title="$post->title" />
```

- **Always use `contentBlocks()`**, not `$post->content` or `$post->body`. It also works for posts written before richer news was turned on, and gives headings the IDs that `inThisIssue()` links to.
- `inThisIssue()` is empty when there are fewer than three main headings; `inThisIssue(2)` changes that, and `headings()` always lists them all. Headings can be blocks or typed into a text block. Subheadings, and headings inside any other kind of block, aren't listed. If the website has its own copy of `blocks/heading.blade.php`, it must output `$data['id']` as the heading's `id` when it's set.
- `leadPhoto()` is a `SelectedImage`, or null. Older posts may have an `$post->image` path instead, to use when there's no lead photo.
- The film component shows nothing without a film. For other markup, `$post->film()` is null or has `url` and `embedUrl()`, which is null if the film can only be linked to. Posts with films: `NewsPost::query()->published()->whereNotNull('film_url')`.
- Playing films needs `https://www.youtube-nocookie.com` and `https://player.vimeo.com` in `frame-src`, if the website has a content security policy.

If `link_url` is set, link headlines to it, and redirect the post's own address too:

```php
if ($post->link_url) {
    return redirect()->away($post->link_url);
}
```

Previews are set up [as before](#previews). For a post with a `link_url`, show the post in the preview rather than redirecting.

#### Listing posts

```php
use AdamMarshall\FilamentCms\Models\NewsCategory;
use AdamMarshall\FilamentCms\Models\NewsPost;

$lead = NewsPost::leadStory(); // Null if nothing is published.

$posts = NewsPost::query()
    ->published()
    ->with('category')
    ->inCategory($request->string('category')->toString()) // A slug or a category. Empty for all posts.
    ->when($lead, fn ($query) => $query->whereKeyNot($lead->id))
    ->latest('published_at')
    ->paginate(10);

$categories = NewsCategory::query()
    ->whereHas('posts', fn ($query) => $query->published()) // Leaves out empty ones.
    ->ordered()
    ->get();

$related = $post->related(); // Three posts, or pass a number.
```

- **Categories** have a `name` for lists ("Newsletters"), and `label()` for a single post ("Newsletter"). The `slug` is made when a category is created and doesn't change if it's renamed. A category can't be deleted while it has posts.
- **The lead story** is chosen with "Make lead story" in the list of posts or while editing one, and stays until another is chosen. If none is, it's the newest published post. Choosing a draft or scheduled post keeps the current lead until that one is published. In code, use `$post->chooseAsLead()` and `$post->stopLeading()`.
- **Related posts** are from the same category first, then the rest, newest first.

#### Posts from before it was turned on

Their text shows in the block editor as one text block. Saving stores it in `content`, and the original stays in `body`, unused. Editors have to choose a category the next time they save one.

To create posts in code, such as an import, write to `content`:

```php
NewsPost::create([
    'title' => 'A gala to remember',
    'slug' => 'a-gala-to-remember',
    'category_id' => $newsletters->id,
    'lead_photo' => ['library_image' => $image->id, 'alt' => null, 'caption' => null],
    'content' => [
        ['type' => 'rich_text', 'data' => ['body' => '<p>The gala drew big crowds.</p>']],
        ['type' => 'heading', 'data' => ['text' => 'New planters', 'level' => 'h2']],
    ],
    'published_at' => '2025-09-30 09:00:00',
]);
```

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

To put a form in a template rather than a page, use its id or model: `<x-filament-cms::enquiry-form :form="$form" />`. Visitors choose the type with radio buttons, or from a drop-down list with `types-as="list"`.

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

This is separate from the `show_in_menu` field on pages, which is for websites that build a menu from the page tree. It still works, and has no effect on these menus. If the website doesn't use it, take its switch off the page form and its column off the page list:

```php
FilamentCmsPlugin::make()
    ->hideShowInMenu(),
```

Nothing stored changes: pages keep the value they have, and new ones are saved with it on.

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

For the website's own models, say which resource edits each one. The button is named after the resource's label and follows the model's policy:

```php
FilamentCmsPlugin::make()
    ->adminBar([Event::class => EventResource::class]),
```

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

The section blocks have [more colours](#backgrounds-and-colours).

To change the markup, publish the views with `php artisan vendor:publish --tag=filament-cms-views` and edit the copies in `resources/views/vendor/filament-cms`.

## Testing

```bash
composer install
composer test
```
