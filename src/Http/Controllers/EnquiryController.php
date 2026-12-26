<?php

namespace AdamMarshall\FilamentCms\Http\Controllers;

use AdamMarshall\FilamentCms\Mail\EnquiryReceived;
use AdamMarshall\FilamentCms\Models\Enquiry;
use AdamMarshall\FilamentCms\Models\Form;
use AdamMarshall\FilamentCms\View\Components\EnquiryForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class EnquiryController
{
    /** Enquiries accepted from one address in each period, across all forms. */
    protected const LIMIT = 5;

    protected const LIMIT_SECONDS = 600;

    public function __invoke(Request $request, Form $form): RedirectResponse
    {
        // Said out loud rather than quietly dropped, in case a browser filled it in for a real
        // person. It comes back empty, so sending again works for them.
        if (filled($request->input(EnquiryForm::HONEYPOT))) {
            return $this->reject($request, $form, ['form' => 'Your enquiry wasn’t sent. Please try sending it again.']);
        }

        $type = $form->findType($request->input('type'));

        if ($type === null) {
            return $this->reject($request, $form, ['type' => 'Choose one of the options.']);
        }

        $questions = $form->questionsFor($type['key']);
        $validator = $this->validator($request, $questions);

        if ($validator->fails()) {
            return $this->reject($request, $form, $validator->errors()->toArray());
        }

        $limiter = 'filament-cms.enquiries.'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiter, self::LIMIT)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiter) / 60);

            return $this->reject($request, $form, [
                'form' => 'Too many enquiries have been sent from your connection. Please try again in '
                    .$minutes.' '.Str::plural('minute', $minutes).'.',
            ]);
        }

        RateLimiter::hit($limiter, self::LIMIT_SECONDS);

        $this->email($this->save($form, $type, $questions, $request), $type['email'] ?? null);

        return redirect()->back()
            ->with(EnquiryForm::SENT, $form->id)
            ->withFragment(EnquiryForm::anchor($form));
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    protected function validator(Request $request, array $questions): \Illuminate\Validation\Validator
    {
        $rules = [];
        $messages = [];

        foreach ($questions as $question) {
            $field = 'answers.'.$question['key'];

            $rules[$field] = [
                'bail',
                Form::isRequired($question) ? ($question['kind'] === 'checkbox' ? 'accepted' : 'required') : 'nullable',
                'string',
                $question['kind'] === 'textarea' ? 'max:5000' : 'max:255',
                ...match ($question['kind']) {
                    'email' => ['email'],
                    'number' => ['integer', 'min:0'],
                    'date' => ['date_format:Y-m-d'],
                    'select' => [Rule::in($question['options'] ?? [])],
                    default => [],
                },
            ];

            $messages += [
                "{$field}.required" => ($question['kind'] === 'select' ? 'Choose an answer for' : 'Fill in')." “{$question['label']}”.",
                "{$field}.accepted" => "Tick “{$question['label']}”.",
                "{$field}.email" => 'Enter an email address like name@example.com.',
                "{$field}.integer" => 'Enter a whole number, like 25.',
                "{$field}.min" => 'Enter a whole number, like 25.',
                "{$field}.date_format" => 'Enter a real date.',
                "{$field}.in" => 'Choose one of the options.',
                "{$field}.max" => 'Use :max characters or fewer.',
                "{$field}.string" => 'Enter a valid answer.',
            ];
        }

        return Validator::make($request->only('answers'), $rules, $messages);
    }

    /**
     * @param  array<string, string|array<int, string>>  $errors
     */
    protected function reject(Request $request, Form $form, array $errors): RedirectResponse
    {
        return redirect()->back()
            ->withInput($request->only('type', 'answers'))
            ->withErrors($errors, EnquiryForm::anchor($form))
            ->withFragment(EnquiryForm::anchor($form));
    }

    /**
     * @param  array{key: string, label: string}  $type
     * @param  array<int, array<string, mixed>>  $questions
     */
    protected function save(Form $form, array $type, array $questions, Request $request): Enquiry
    {
        $answers = collect($questions)->map(fn (array $question): array => [
            'kind' => $question['kind'],
            'label' => $question['label'],
            'value' => $this->answer($question, $request->input('answers.'.$question['key'])),
        ]);

        return $form->enquiries()->create([
            'type' => $type['label'],
            'name' => $answers->firstWhere('kind', 'name')['value'],
            'email' => $answers->firstWhere('kind', 'email')['value'],
            'answers' => $answers
                ->whereNotIn('kind', Form::SENDER_KINDS)
                ->map(fn (array $answer): array => ['label' => $answer['label'], 'value' => $answer['value']])
                ->values()
                ->all(),
        ]);
    }

    protected function answer(array $question, ?string $value): ?string
    {
        return match (true) {
            $question['kind'] === 'checkbox' => filled($value) ? 'Yes' : 'No',
            blank($value) => null,
            $question['kind'] === 'date' => Carbon::createFromFormat('!Y-m-d', $value)->format('l j F Y'),
            $question['kind'] === 'textarea' => $value,
            default => Str::squish($value),
        };
    }

    /**
     * The enquiry is already saved, so a fault with the mail server is logged rather than
     * shown to the sender. The CMS shows staff which enquiries weren't emailed.
     */
    protected function email(Enquiry $enquiry, ?string $address): void
    {
        if (blank($address)) {
            return;
        }

        try {
            Mail::to($address)->send(new EnquiryReceived($enquiry));
            $enquiry->update(['emailed_to' => $address]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
