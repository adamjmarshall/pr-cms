<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The type and questions are kept as they were worded when the enquiry was sent, so editing
 * the form doesn't change what people appear to have said.
 */
class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    use MassPrunable;

    protected $table = 'cms_enquiries';

    protected $fillable = [
        'form_id',
        'type',
        'name',
        'email',
        'answers',
        'emailed_to',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /**
     * Enquiries older than their form keeps them for.
     */
    public function prunable(): Builder
    {
        return static::query()->where(function (Builder $query): void {
            $query->whereRaw('1 = 0'); // Without any forms, nothing below would limit what's deleted.

            foreach (Form::query()->pluck('keep_months', 'id') as $form => $months) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('form_id', $form)
                    ->where('created_at', '<=', now()->subMonthsNoOverflow($months)));
            }
        });
    }

    protected static function newFactory(): EnquiryFactory
    {
        return EnquiryFactory::new();
    }
}
