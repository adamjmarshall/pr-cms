<?php

use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Pages\ListEnquiries;
use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages\CreateForm;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages\EditForm;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages\ListForms;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Models\Enquiry;
use AdamMarshall\FilamentCms\Models\Form;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('forms and enquiries need their own permission', function () {
    $enquiry = Enquiry::factory()->create();

    signInWith('Manage Website Pages', 'Manage Website News', 'Manage Website Documents', 'Manage Website Links');
    Livewire::test(ListForms::class)->assertForbidden();
    Livewire::test(ListEnquiries::class)->assertForbidden();
    Livewire::test(ViewEnquiry::class, ['record' => $enquiry->id])->assertForbidden();
});

test('the permission still works with a config published before forms existed', function () {
    config(['filament-cms.permissions' => ['pages' => 'Manage Website Pages']]);
    signInWith('Manage Website Enquiries');

    Livewire::test(ListEnquiries::class)->assertOk();
});

test('editors can build a form', function () {
    signInWith('Manage Website Enquiries');

    Livewire::test(CreateForm::class)
        ->assertFormSet(['keep_months' => 12])
        ->fillForm([
            'name' => 'Bookings',
            'types' => [
                ['key' => 'group', 'label' => 'Group visit', 'email' => 'groups@example.com'],
                ['key' => 'rally', 'label' => 'Caravan rally', 'email' => null],
            ],
            'questions' => [
                ['key' => 'n', 'kind' => 'name', 'label' => 'Name'],
                ['key' => 'e', 'kind' => 'email', 'label' => 'Email'],
                ['key' => 'j', 'kind' => 'select', 'label' => 'Journey', 'options' => ['Return', 'Single'], 'types' => ['group'], 'required' => true],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $form = Form::sole();
    expect($form->types[0])->toBe(['key' => 'group', 'label' => 'Group visit', 'email' => 'groups@example.com'])
        ->and($form->types[1]['email'])->toBeNull()
        ->and($form->questions[2])->toMatchArray(['key' => 'j', 'options' => ['Return', 'Single'], 'types' => ['group'], 'required' => true]);

    Livewire::test(EditForm::class, ['record' => $form->id])->call('save')->assertHasNoFormErrors();
    expect($form->fresh()->questions)->toEqual($form->questions);

    Livewire::test(ListForms::class)->assertSee('Caravan rally')->assertDontSee('Group visit');
});

test('a new form starts with the questions every form needs, and keys for each', function () {
    signInWith('Manage Website Enquiries');

    Livewire::test(CreateForm::class)
        ->fillForm(['name' => 'Contact', 'types' => [['label' => 'General']]])
        ->call('create')
        ->assertHasNoFormErrors();

    $form = Form::sole();
    expect(array_column($form->questions, 'kind'))->toBe(['name', 'email'])
        ->and($form->questions[0]['key'])->not->toBeEmpty()
        ->and($form->questions[0]['key'])->not->toBe($form->questions[1]['key'])
        ->and($form->types[0]['key'])->not->toBeEmpty();
});

test('a form has to ask for a name and email', function () {
    signInWith('Manage Website Enquiries');

    Livewire::test(CreateForm::class)
        ->fillForm([
            'name' => 'Contact',
            'types' => [['key' => 'a', 'label' => 'General']],
            'questions' => [['key' => 'n', 'kind' => 'name', 'label' => 'Name']],
        ])
        ->call('create')
        ->assertHasFormErrors(['questions']);

    expect(fn () => Form::factory()->create(['questions' => []]))->toThrow(InvalidArgumentException::class);
});

test('forms can only be deleted once their enquiries have gone', function () {
    signInWith('Manage Website Enquiries');
    $enquiry = Enquiry::factory()->create();

    Livewire::test(EditForm::class, ['record' => $enquiry->form_id])->assertActionHidden(DeleteAction::class);

    Gate::before(fn () => true); // As for a super admin.
    Livewire::test(EditForm::class, ['record' => $enquiry->form_id])->assertActionHidden(DeleteAction::class);

    $enquiry->delete();
    Livewire::test(EditForm::class, ['record' => $enquiry->form_id])->callAction(DeleteAction::class);
    expect(Form::count())->toBe(0);
});

test('page editors can add a form to a page', function () {
    signInWith('Manage Website Pages');
    $form = Form::factory()->create();

    Livewire::test(CreatePage::class)
        ->assertSee('Enquiry form')
        ->fillForm(['title' => 'Bookings', 'slug' => 'bookings', 'content' => [['type' => 'enquiry_form', 'data' => ['form' => $form->id]]]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::sole()->content[0]['data']['form'])->toEqual($form->id);
});

test('enquiries can be searched, read and deleted', function () {
    signInWith('Manage Website Enquiries');
    $jane = Enquiry::factory()->create(['name' => 'Jane Smith', 'answers' => [['label' => 'Journey', 'value' => "Return\n<b>please</b>"], ['label' => 'Phone', 'value' => null]]]);
    $sam = Enquiry::factory()->create(['name' => 'Sam Jones', 'emailed_to' => 'groups@example.com']);

    Livewire::test(ListEnquiries::class)
        ->assertSee('Not emailed')
        ->assertSee('groups@example.com')
        ->searchTable('Jane')
        ->assertCanSeeTableRecords([$jane])
        ->assertCanNotSeeTableRecords([$sam]);

    Livewire::test(ViewEnquiry::class, ['record' => $jane->id])
        ->assertSeeInOrder(['Jane Smith', 'Journey', "Return<br />\n&lt;b&gt;please&lt;/b&gt;", 'Phone', 'Not answered'], false)
        ->callAction(DeleteAction::class);

    Livewire::test(ListEnquiries::class)
        ->selectTableRecords([$sam->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect(Enquiry::count())->toBe(0);
});

test('enquiries are deleted once their form has kept them long enough', function () {
    $year = Form::factory()->create();
    $month = Form::factory()->create(['keep_months' => 1]);
    $this->travelTo('2027-03-31 12:00');

    $kept = Enquiry::factory()->for($year)->create(['created_at' => '2026-04-01']);
    $new = Enquiry::factory()->for($month)->create(['created_at' => '2027-03-01']);
    Enquiry::factory()->for($year)->create(['created_at' => '2026-03-30']);
    Enquiry::factory()->for($month)->create(['created_at' => '2027-02-27']);

    $command = collect(app(Schedule::class)->events())->sole();
    expect($command->expression)->toBe('0 0 * * *')->and($command->command)->toContain('model:prune');

    $this->artisan('model:prune', ['--model' => [Enquiry::class]])->assertSuccessful();
    expect(Enquiry::pluck('id')->all())->toBe([$kept->id, $new->id]);
});
