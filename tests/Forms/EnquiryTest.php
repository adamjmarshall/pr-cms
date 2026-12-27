<?php

use AdamMarshall\FilamentCms\Mail\EnquiryReceived;
use AdamMarshall\FilamentCms\Models\Enquiry;
use AdamMarshall\FilamentCms\Models\Form;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Previews;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Mail::fake();
    Filament::setCurrentPanel(null);

    $this->form = Form::factory()->create([
        'types_label' => 'What are you planning?',
        'types' => [
            ['key' => 'group', 'label' => 'Group visit', 'email' => 'groups@example.com'],
            ['key' => 'rally', 'label' => 'Caravan rally', 'email' => null],
        ],
        'questions' => [
            ['key' => 'name', 'kind' => 'name', 'label' => 'Name'],
            ['key' => 'email', 'kind' => 'email', 'label' => 'Email'],
            ['key' => 'date', 'kind' => 'date', 'label' => 'First day', 'types' => ['rally'], 'required' => true],
            ['key' => 'count', 'kind' => 'number', 'label' => 'Number of people', 'types' => ['group'], 'required' => true, 'help' => 'Roughly is fine'],
            ['key' => 'journey', 'kind' => 'select', 'label' => 'Journey', 'types' => ['group'], 'options' => ['Return', 'Single']],
            ['key' => 'access', 'kind' => 'checkbox', 'label' => 'Someone needs help to board'],
            ['key' => 'more', 'kind' => 'textarea', 'label' => 'Anything else?'],
        ],
        'note' => '<p>See our <a href="/privacy">privacy policy</a></p>',
    ]);

    Route::middleware('web')->get('bookings', fn () => view('test::page', ['page' => Page::factory()->make([
        'content' => [['type' => 'enquiry_form', 'data' => ['form' => $this->form->id]]],
    ])]));
});

/**
 * Sends the form from the bookings page.
 */
function enquire(string $type, array $answers, array $extra = []): TestResponse
{
    return test()->from('bookings')->post('cms-forms/'.test()->form->id, ['type' => $type, 'answers' => $answers, ...$extra]);
}

function groupAnswers(array $answers = []): array
{
    return ['name' => 'Jane Smith', 'email' => 'jane@example.org', 'count' => '30', ...$answers];
}

test('the form is labelled and shows questions for the chosen type', function () {
    $html = $this->get('bookings')->assertOk()
        ->assertSee('What are you planning?')
        ->assertSee('<label for="enquiry-form-1-question-0"', false)
        ->assertSee('autocomplete="email"', false)
        ->assertSee('aria-describedby="enquiry-form-1-question-3-help"', false)
        ->assertSee('privacy policy</a>', false)
        ->assertSee('#enquiry-form-1:not(:has(#enquiry-form-1-type-1:checked)) #enquiry-form-1-question-2-field { display: none }', false)
        ->assertDontSee('groups@example.com')
        ->getContent();

    expect($html)->toMatch('/value="group"[^>]*checked/')->not->toMatch('/value="rally"[^>]*checked/');
});

test('links can choose the type', function () {
    expect($this->get('bookings?enquiry=caravan-rally')->getContent())->toMatch('/value="rally"[^>]*checked/')
        ->and($this->get('bookings?enquiry[]=x')->assertOk()->getContent())->toMatch('/value="group"[^>]*checked/');
});

test('types can be a drop-down list', function () {
    Route::get('contact', fn () => Blade::render('<x-filament-cms::enquiry-form :form="1" types-as="list" />'))->middleware('web');

    $html = $this->get('contact?enquiry=caravan-rally')->assertOk()
        ->assertSee('<label for="enquiry-form-1-type"', false)
        ->assertSee('<select id="enquiry-form-1-type" name="type"', false)
        ->assertDontSee('type="radio"', false)
        ->getContent();

    // The options have the ids that the rules for hiding questions look for.
    expect($html)->toMatch('/<option value="rally" id="enquiry-form-1-type-1"\s+selected/');

    $this->from('contact')->followingRedirects()
        ->post(route('filament-cms.forms.submit', 1), ['type' => 'unknown'])
        ->assertSee('<a href="#enquiry-form-1-type"', false);
});

test('an enquiry is saved, emailed and confirmed', function () {
    enquire('group', groupAnswers(['journey' => 'Return', 'access' => '1', 'date' => 'ignored', 'more' => "Line one\nLine two"]))
        ->assertRedirect('bookings#enquiry-form-1');

    $enquiry = Enquiry::sole();
    expect($enquiry->only('type', 'name', 'email', 'emailed_to'))->toBe([
        'type' => 'Group visit', 'name' => 'Jane Smith', 'email' => 'jane@example.org', 'emailed_to' => 'groups@example.com',
    ])->and($enquiry->answers)->toBe([
        ['label' => 'Number of people', 'value' => '30'],
        ['label' => 'Journey', 'value' => 'Return'],
        ['label' => 'Someone needs help to board', 'value' => 'Yes'],
        ['label' => 'Anything else?', 'value' => "Line one\nLine two"],
    ]);

    Mail::assertSentCount(1);
    Mail::assertSent(EnquiryReceived::class, fn (EnquiryReceived $mail) => $mail->hasTo('groups@example.com')
        && $mail->hasReplyTo('jane@example.org', 'Jane Smith')
        && $mail->hasSubject('Group visit: enquiry from Jane Smith'));

    $this->get('bookings')->assertSee('role="status"', false)->assertSee('We’ve received your enquiry')->assertDontSee('<form', false);
    $this->get('bookings')->assertSee('<form', false);
});

test('the email holds the answers safely, and a link to the CMS', function () {
    $mail = new EnquiryReceived($enquiry = Enquiry::factory()->create([
        'name' => '<b>Jane</b>', 'answers' => [['label' => 'More', 'value' => "One\n<script>"], ['label' => 'Phone', 'value' => null]],
    ]));

    $mail->assertSeeInHtml('&lt;b&gt;Jane&lt;/b&gt;', false);
    $mail->assertSeeInHtml("One<br />\n&lt;script&gt;", false);
    $mail->assertSeeInHtml(url("admin/enquiries/{$enquiry->id}"), false);
    $mail->assertSeeInText("One\n<script>");
    $mail->assertSeeInText('Phone: Not answered');
});

test('types without an address are saved but not emailed', function () {
    enquire('rally', ['name' => 'Jane', 'email' => 'jane@example.org', 'date' => '2027-01-01'])->assertRedirect();

    expect(Enquiry::sole()->emailed_to)->toBeNull()
        ->and(Enquiry::sole()->answers[0])->toBe(['label' => 'First day', 'value' => 'Friday 1 January 2027']);
    Mail::assertNothingOutgoing();
});

test('an enquiry is kept and confirmed if the email cannot be sent', function () {
    Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Mail server down'));

    enquire('group', groupAnswers())->assertSessionHasNoErrors();

    expect(Enquiry::sole()->emailed_to)->toBeNull();
    $this->get('bookings')->assertSee('We’ve received your enquiry');
});

test('mistakes are explained next to each question, keeping what was typed', function () {
    enquire('rally', ['name' => 'Jane "JJ" Smith', 'email' => 'jane', 'date' => '', 'access' => '1', 'more' => '</textarea>Hi'])
        ->assertRedirect('bookings#enquiry-form-1');

    $html = $this->get('bookings')
        ->assertSee('role="alert"', false)
        ->assertSee('<a href="#enquiry-form-1-question-1"', false)
        ->assertSee('Enter an email address like name@example.com.')
        ->assertSee('Fill in “First day”.')
        ->assertSee('aria-describedby="enquiry-form-1-question-1-error"', false)
        ->assertSee('value="Jane &quot;JJ&quot; Smith"', false)
        ->assertSee('value="jane"', false)
        ->assertSee('&lt;/textarea&gt;Hi', false)
        ->assertDontSee('Fill in “Number of people”.')
        ->getContent();

    expect($html)->toMatch('/value="rally"[^>]*checked/')->toMatch('/type="checkbox"[^>]*checked/')
        ->and(Enquiry::count())->toBe(0);
});

test('answers have to suit the question', function (array $answers, string $field) {
    enquire('group', groupAnswers($answers))->assertSessionHasErrorsIn('enquiry-form-1', "answers.{$field}");
    $this->get('bookings')->assertOk();

    expect(Enquiry::count())->toBe(0);
})->with([
    'number' => [['count' => 'lots'], 'count'],
    'negative number' => [['count' => '-1'], 'count'],
    'choice' => [['journey' => 'By boat'], 'journey'],
    'too long' => [['name' => str_repeat('a', 256)], 'name'],
    'list instead of text' => [['more' => ['a']], 'more'],
]);

test('an unknown type is refused', function () {
    enquire('nope', groupAnswers())->assertSessionHasErrorsIn('enquiry-form-1', 'type');
    expect(Enquiry::count())->toBe(0);
});

test('mistakes on one form do not show on another', function () {
    enquire('group', ['name' => 'Jane']);
    $other = Form::factory()->create();

    $this->withSession(session()->all())
        ->blade('<x-filament-cms::enquiry-form :form="$form" />', ['form' => $other])
        ->assertDontSee('There’s a problem')
        ->assertDontSee('Jane')
        ->assertDontSee('type="radio"', false);
});

test('spam bots that fill in the hidden field are refused', function () {
    enquire('group', groupAnswers(), ['cms_leave_empty' => 'https://spam.example'])->assertRedirect();

    expect(Enquiry::count())->toBe(0);
    $this->get('bookings')->assertSee('Please try sending it again')->assertSee('value="Jane Smith"', false)->assertDontSee('spam.example');
});

test('one connection can only send a few enquiries at a time', function () {
    foreach (range(1, 5) as $ignored) {
        enquire('group', groupAnswers())->assertSessionHasNoErrors();
    }

    enquire('group', groupAnswers());
    expect(Enquiry::count())->toBe(5);
    $this->get('bookings')->assertSee('Too many enquiries')->assertSee('value="Jane Smith"', false);

    $this->travel(11)->minutes();
    enquire('group', groupAnswers());
    expect(Enquiry::count())->toBe(6);
});

test('forms cannot be sent from a preview', function () {
    signInWith('Manage Website Pages');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $token = Previews::store(Page::class, null, [
        'title' => 'Bookings',
        'content' => [['type' => 'enquiry_form', 'data' => ['form' => $this->form->id]]],
    ]);

    $this->get("admin/previews/{$token}")->assertOk()->assertSee('Enquiries can’t be sent from a preview.');
});

test('a form that has been deleted leaves the rest of the page alone', function () {
    $this->form->delete();
    $this->get('bookings')->assertOk()->assertDontSee('<form', false);
});
