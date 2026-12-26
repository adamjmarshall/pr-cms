<?php

use AdamMarshall\FilamentCms\Filament\Forms\ImagePicker;
use AdamMarshall\FilamentCms\Filament\Resources\Images\ImageResource;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\CreateImage;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\EditImage;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\ListImages;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Tables\ImagePickerTable;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\EditPage;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Models\Image;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Tests\Event;
use AdamMarshall\FilamentCms\Tests\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\TableSelect\Livewire\TableSelectLivewireComponent;
use Filament\Panel;
use Filament\Schemas\Schema as FilamentSchema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Schema::create('events', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->json('photo')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });
});

/**
 * A JPEG that is red on the left and blue on the right, optionally with an EXIF orientation.
 */
function jpeg(int $width, int $height, ?int $orientation = null): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, intdiv($width, 2), $height, imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, intdiv($width, 2), 0, $width, $height, imagecolorallocate($image, 0, 0, 255));
    ob_start();
    imagejpeg($image);
    $jpeg = ob_get_clean();

    if ($orientation === null) {
        return $jpeg;
    }

    $exif = "Exif\0\0MM\0*".pack('N', 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, $orientation, 0).pack('N', 0);

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
}

function libraryImage(array $attributes = [], ?string $contents = null): Image
{
    $file = 'images/'.fake()->uuid().'.jpg';
    Storage::disk('cms')->put($file, $contents ?? jpeg(1000, 500));

    return Image::factory()->create(['file' => $file, ...$attributes]);
}

function pageShowing(Image $image, array $attributes = [], array $text = []): Page
{
    return Page::factory()->create([
        'content' => [['type' => 'photo', 'data' => ['photo' => ['library_image' => $image->id, 'alt' => null, 'caption' => null, ...$text]]]],
        ...$attributes,
    ]);
}

test('the library is off unless the website turns it on', function () {
    $resources = function (FilamentCmsPlugin $plugin): array {
        $plugin->register($panel = Panel::make()->id('other'));

        return $panel->getResources();
    };

    expect($resources(FilamentCmsPlugin::make()))->toHaveCount(4)->not->toContain(ImageResource::class)
        ->and($resources(FilamentCmsPlugin::make()->imageLibrary(false)))->not->toContain(ImageResource::class)
        ->and($resources(FilamentCmsPlugin::make()->imageLibrary()))->toContain(ImageResource::class);
});

test('anyone who can edit pages or news can use the library', function (string $permission, bool $isAllowed) {
    signInWith($permission);
    $image = Image::factory()->create();

    foreach (['viewAny' => Image::class, 'create' => Image::class, 'update' => $image, 'delete' => $image] as $ability => $on) {
        expect(Gate::allows($ability, $on))->toBe($isAllowed);
    }

    $response = $this->get(ImageResource::getUrl());
    $isAllowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    ['Manage Website Pages', true],
    ['Manage Website News', true],
    ['Manage Website Documents', false],
]);

test('an image can be uploaded with its details', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreateImage::class)
        ->fillForm(['file' => [UploadedFile::fake()->createWithContent('rowsley_south-station.jpg', jpeg(1000, 500))]])
        ->assertFormSet(['title' => 'Rowsley south station'])
        ->call('create')
        ->assertHasFormErrors(['alt' => 'required'])
        ->fillForm([
            'category' => 'Stations',
            'alt' => 'A steam engine at the platform',
            'caption' => 'Rowsley in spring',
            'credit' => 'Photo: Jane Smith',
            'focal_point' => ['x' => 20, 'y' => 75],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $image = Image::sole();

    expect($image)
        ->title->toBe('Rowsley south station')
        ->alt->toBe('A steam engine at the platform')
        ->decorative->toBeFalse()
        ->width->toBe(1000)
        ->height->toBe(500)
        ->and($image->objectPosition())->toBe('20% 75%')
        ->and(array_column($image->sizes, 'width'))->toEqualCanonicalizing([400, 800, 1000]);
    Storage::disk('cms')->assertExists([$image->file, ...array_column($image->sizes, 'file')]);
});

test('decorative images do not need alt text', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreateImage::class)
        ->fillForm(['file' => [UploadedFile::fake()->createWithContent('steam.jpg', jpeg(100, 50))], 'decorative' => true])
        ->assertFormFieldHidden('alt')
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Image::sole())->decorative->toBeTrue()->alt->toBeNull();
});

test('only images of a sensible size can be uploaded', function (UploadedFile $file) {
    signInWith('Manage Website Pages');

    Livewire::test(CreateImage::class)
        ->fillForm(['file' => [$file], 'title' => 'Test', 'alt' => 'Test'])
        ->call('create')
        ->assertHasFormErrors(['file']);

    expect(Image::count())->toBe(0);
})->with([
    'not an image' => fn () => UploadedFile::fake()->create('policy.pdf', 10, 'application/pdf'),
    'over 10 MB' => fn () => UploadedFile::fake()->createWithContent('big.jpg', jpeg(100, 50).str_repeat('x', 10 * 1024 * 1024)),
    // A real JPEG whose header claims to be 60,000 pixels across.
    'too many pixels' => fn () => UploadedFile::fake()->createWithContent('huge.jpg', preg_replace('/(\xFF\xC0\x00\x11\x08)..../s', "$1\xEA\x60\xEA\x60", jpeg(100, 50), 1)),
]);

test('copies of photos taken on their side are turned upright', function (int $orientation, bool $isRedFirst) {
    $image = libraryImage(contents: jpeg(1000, 500, $orientation));

    expect($image)->width->toBe(500)->height->toBe(1000);

    $copy = imagecreatefromstring(Storage::disk('cms')->get($image->path(400)));
    $top = imagecolorsforindex($copy, imagecolorat($copy, 200, 100));

    expect([imagesx($copy), imagesy($copy)])->toBe([400, 800])
        ->and($top['red'] > $top['blue'])->toBe($isRedFirst);
})->with([[5, true], [6, true], [7, false], [8, false]]);

test('transparency is kept in copies', function () {
    $png = imagecreatetruecolor(900, 900);
    imagesavealpha($png, true);
    imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
    ob_start();
    imagepng($png);
    $image = libraryImage(contents: ob_get_clean());

    $copy = imagecreatefromstring(Storage::disk('cms')->get($image->path(400)));

    expect(imagecolorsforindex($copy, imagecolorat($copy, 10, 10))['alpha'])->toBe(127);
});

test('a large photo is resized within the memory limit, which is then put back', function () {
    $contents = jpeg(6000, 4000);
    $limit = ini_get('memory_limit');
    ini_set('memory_limit', '128M');

    try {
        $image = libraryImage(contents: $contents);

        expect(ini_get('memory_limit'))->toBe('128M')
            ->and(array_column($image->sizes, 'width'))->toEqualCanonicalizing([400, 800, 1200, 1600, 2400]);
    } finally {
        ini_set('memory_limit', $limit);
    }
});

test('an image is still usable if copies cannot be made', function () {
    $image = libraryImage(contents: 'not an image');

    expect($image)->sizes->toBe([])->width->toBeNull()
        ->and(Blade::render('<x-filament-cms::image :image="$image" />', ['image' => $image]))
        ->toContain('src="'.Storage::disk('cms')->url($image->file).'"')
        ->not->toContain('srcset');
});

test('replacing the file keeps the image where it is used and removes the old files', function () {
    signInWith('Manage Website Pages');
    $image = libraryImage();
    $page = pageShowing($image);
    $old = [$image->file, ...array_column($image->sizes, 'file')];

    Livewire::test(EditImage::class, ['record' => $image->getKey()])
        ->assertSee($page->title)
        ->fillForm(['file' => [UploadedFile::fake()->createWithContent('new.jpg', jpeg(600, 600))]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($image->refresh())->width->toBe(600)
        ->and($page->refresh()->content[0]['data']['photo']['library_image'])->toBe($image->id);
    Storage::disk('cms')->assertMissing($old);
    Storage::disk('cms')->assertExists([$image->file, ...array_column($image->sizes, 'file')]);
});

test('editing details leaves the files alone', function () {
    signInWith('Manage Website Pages');
    $image = libraryImage();
    $sizes = $image->sizes;

    Livewire::test(EditImage::class, ['record' => $image->getKey()])
        ->fillForm(['caption' => 'New caption'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($image->refresh())->caption->toBe('New caption')->sizes->toEqual($sizes);
    Storage::disk('cms')->assertExists($image->file);
});

test('an unused image can be deleted, along with its files', function () {
    signInWith('Manage Website Pages');
    $image = libraryImage();

    Livewire::test(EditImage::class, ['record' => $image->getKey()])
        ->assertSee('Not used anywhere yet.')
        ->callAction('delete');

    expect(Image::count())->toBe(0)
        ->and(Storage::disk('cms')->allFiles())->toBe([]);
});

test('an image in use cannot be deleted and editors are shown where it is', function () {
    signInWith('Manage Website Pages');
    $image = libraryImage();
    $page = pageShowing($image, ['title' => 'Our stations', 'published_at' => null]);
    $event = Event::create(['name' => 'Santa Specials', 'photo' => ['library_image' => $image->id]]);
    $event->delete(); // Soft deleted, so it could come back.

    Livewire::test(ListImages::class)
        ->assertTableColumnStateSet('uses', '2 places', $image)
        ->mountAction(TestAction::make('delete')->table($image))
        ->assertMountedActionModalSee(['This image is in use', 'Our stations', 'Santa Specials'])
        ->assertMountedActionModalSeeHtml(PageResource::getUrl('edit', ['record' => $page]))
        ->callMountedAction();

    expect($image->fresh())->not->toBeNull()
        ->and($image->delete())->toBeFalse();

    $page->update(['content' => []]);
    $event->forceDelete();

    expect($image->delete())->toBeTrue();
});

test('images with similar ids are not mixed up', function () {
    $image = Image::factory()->create(['id' => 1]);
    $other = Image::factory()->create(['id' => 12]);
    pageShowing($other);
    pageShowing($other, ['content' => [['type' => 'gallery', 'data' => ['rows' => [['photo' => ['library_image' => 12]], ['photo' => ['library_image' => '12']]]]]]]);

    expect(ImageUsages::for($image))->toBeEmpty()
        ->and(ImageUsages::for($other))->toHaveCount(2)
        ->and(ImageUsages::counts())->toBe([12 => 2]);
});

test('the library can be searched and filtered', function () {
    signInWith('Manage Website News');
    $station = Image::factory()->create(['category' => 'Stations', 'credit' => 'Photo: Jane Smith']);
    $engine = Image::factory()->create(['category' => 'Engines']);

    Livewire::test(ListImages::class)
        ->searchTable('Jane Smith')
        ->assertCanSeeTableRecords([$station])
        ->assertCanNotSeeTableRecords([$engine])
        ->searchTable('')
        ->filterTable('category', 'Engines')
        ->assertCanSeeTableRecords([$engine])
        ->assertCanNotSeeTableRecords([$station]);

    Livewire::test(TableSelectLivewireComponent::class, ['tableConfiguration' => base64_encode(ImagePickerTable::class)])
        ->assertCanSeeTableRecords([$station, $engine]);
});

test('an image can be chosen for a page block and its text changed there', function () {
    signInWith('Manage Website Pages');
    $image = libraryImage(['alt' => 'Library alt', 'caption' => 'Library caption']);
    $page = Page::factory()->create(['content' => [['type' => 'photo', 'data' => ['photo' => null]]]]);

    $component = Livewire::test(EditPage::class, ['record' => $page->getKey()]);
    $key = array_key_first($component->get('data.content'));
    $action = fn (string $name) => TestAction::make($name)->schemaComponent("content.{$key}.data.photo");

    $component->call('save')
        ->assertHasFormErrors(["content.{$key}.data.photo" => 'required'])
        ->callAction($action('chooseImage'), ['image' => (string) $image->id])
        ->assertHasNoFormErrors()
        ->assertSee(['Library alt', 'Library caption'])
        ->callAction($action('changeImageText'), ['alt' => 'Alt for this page', 'caption' => null])
        ->assertSee('Alt for this page')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->content[0]['data']['photo'])
        ->toBe(['library_image' => $image->id, 'alt' => 'Alt for this page', 'caption' => null]);

    // Text written for one image won't suit another.
    $other = libraryImage(['alt' => 'Other alt']);
    $component->callAction($action('chooseImage'), ['image' => (string) $other->id])->assertSee('Other alt')->assertDontSee('Alt for this page');

    $component->callAction($action('removeImage'))->call('save')->assertHasFormErrors(["content.{$key}.data.photo" => 'required']);
});

test('an image can be uploaded to the library from a page', function () {
    signInWith('Manage Website Pages');
    $component = Livewire::test(CreatePage::class)->fillForm(['title' => 'About', 'slug' => 'about', 'content' => [['type' => 'photo', 'data' => ['photo' => null]]]]);
    $key = array_key_first($component->get('data.content'));

    $component->callAction(TestAction::make('uploadImage')->schemaComponent("content.{$key}.data.photo"), [
        'file' => [UploadedFile::fake()->createWithContent('engine.jpg', jpeg(500, 500))],
        'title' => 'Engine',
        'alt' => 'An engine',
    ])
        ->assertHasNoFormErrors()
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::sole()->content[0]['data']['photo']['library_image'])->toBe(Image::sole()->id)
        ->and(Image::sole()->alt)->toBe('An engine')
        ->and(ImageUsages::for(Image::sole()))->toHaveCount(1);
});

test('an image that does not exist cannot be saved', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'About', 'slug' => 'about', 'content' => [['type' => 'photo', 'data' => ['photo' => ['library_image' => 999]]]]])
        ->call('create')
        ->assertHasFormErrors();

    expect(Page::count())->toBe(0);
});

test('the picker explains what is missing from the website\'s setup', function () {
    $check = fn (string $model) => FilamentSchema::make(Livewire::test(ListImages::class)->instance())
        ->model($model)->statePath('data')->components([ImagePicker::make('photo')])->getComponents()[0]->getSelectedImage();
    signInWith('Manage Website Pages');

    expect(fn () => $check(User::class))->toThrow('imageLibrary(usedIn: [...])')
        ->and($check(Event::class))->toBeNull()
        ->and($check(NewsPost::class))->toBeNull();

    FilamentCmsPlugin::get()->imageLibrary(false);

    expect(fn () => $check(Page::class))->toThrow('Turn on the image library');
});

test('the component shows the image with its alt text, focal point and sizes', function () {
    $image = libraryImage(['alt' => 'Tea & cake', 'focal_point' => ['x' => 10, 'y' => 90]]);
    $html = Blade::render('<x-filament-cms::image :image="$image" sizes="50vw" class="object-cover" style="color: red" />', ['image' => ['library_image' => $image->id]]);

    expect($html)
        ->toContain('alt="Tea &amp; cake"', 'width="1000"', 'height="500"', 'sizes="50vw"', 'loading="lazy"', 'class="object-cover"', 'object-position: 10% 90%', 'color: red')
        ->toContain(Storage::disk('cms')->url($image->path(400)).' 400w, ', ' 800w, ', ' 1000w"')
        ->not->toContain('<figure', $image->file);

    expect(Blade::render('<x-filament-cms::image :image="$image" loading="eager" />', ['image' => $image]))
        ->toContain('loading="eager"')->not->toContain('lazy');
});

test('the component uses text written for one place over the library\'s', function () {
    $image = libraryImage(['alt' => 'Library alt', 'caption' => 'Library caption', 'credit' => 'Photo: Jane Smith']);
    $render = fn (mixed $value, string $attributes = '') => Blade::render("<x-filament-cms::image :image=\"\$value\" {$attributes} />", ['value' => $value]);

    expect($render(['library_image' => $image->id, 'alt' => 'Other alt', 'caption' => 'Other caption'], 'figure'))
        ->toContain('<figure', 'alt="Other alt"', 'Other caption', 'Photo: Jane Smith')
        ->not->toContain('Library')
        ->and($render($image->id, 'figure'))->toContain('alt="Library alt"', 'Library caption')
        ->and($render($image, 'alt=""'))->toContain('alt=""')->not->toContain('<figure');

    $image->update(['decorative' => true]);

    expect($render($image))->toContain('alt=""');
});

test('the component shows nothing without an image', function (mixed $value) {
    expect(trim(Blade::render('<x-filament-cms::image :image="$value" figure />', ['value' => $value])))->toBe('');
})->with([null, 999, '', [[]], [['library_image' => null]]]);
