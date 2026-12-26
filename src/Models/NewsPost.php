<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\NewsPostFactory;
use AdamMarshall\FilamentCms\Images\SelectedImage;
use AdamMarshall\FilamentCms\News\Film;
use AdamMarshall\FilamentCms\News\Headings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsPost extends Model
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

    protected $table = 'cms_news_posts';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'image',
        'published_at',
        'category_id',
        'author',
        'lead_photo',
        'content',
        'film_url',
        'link_url',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'lead_photo' => 'array',
            'content' => 'array',
            'lead_chosen_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Otherwise a story that led before this one could come back when it's taken down.
        $forget = function (self $post): void {
            if ($post->getOriginal('lead_chosen_at') !== null) {
                static::forgetPastLeads();
            }
        };

        static::updating($forget);
        static::deleting($forget);
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Posts in a category, given the category or its slug. All posts if it's empty, so a
     * filter from the page's address can be passed straight in.
     */
    public function scopeInCategory(Builder $query, NewsCategory|string|null $category): void
    {
        if ($category instanceof NewsCategory) {
            $query->where('category_id', $category->getKey());
        } elseif (filled($category)) {
            $query->whereHas('category', fn (Builder $query) => $query->where('slug', $category));
        }
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at <= now();
    }

    /**
     * The story to lead the news page: the one an editor chose, or the newest. Null if nothing
     * is published.
     */
    public static function leadStory(): ?static
    {
        return static::chosenLead()
            ?? static::query()->published()->latest('published_at')->latest('id')->first();
    }

    /**
     * Makes this the lead story. If it isn't published yet, the current one stays until it is.
     */
    public function chooseAsLead(): void
    {
        $this->getConnection()->transaction(function (): void {
            if ($this->isPublished()) {
                static::clearLeads(static::query()->published());
            }

            $this->setLeadChosenAt(now());
        });
    }

    /**
     * Goes back to the newest post, or cancels leading with this one once it's published.
     */
    public function stopLeading(): void
    {
        if ($this->isPublished()) {
            static::clearLeads(static::query()->published());
        }

        $this->setLeadChosenAt(null);
    }

    /**
     * Whether an editor chose this to lead, either now or once it's published.
     */
    public function isChosenAsLead(): bool
    {
        return $this->lead_chosen_at !== null
            && (! $this->isPublished() || $this->is(static::chosenLead()));
    }

    /**
     * Several posts can have been chosen, as some may not be published yet. Each starts leading
     * when it's chosen or published, whichever is later, and the latest to start is the lead.
     */
    protected static function chosenLead(): ?static
    {
        return static::query()
            ->published()
            ->whereNotNull('lead_chosen_at')
            ->orderByRaw('case when published_at > lead_chosen_at then published_at else lead_chosen_at end desc')
            ->latest('id')
            ->first();
    }

    protected static function forgetPastLeads(): void
    {
        if ($lead = static::chosenLead()) {
            static::clearLeads(static::query()->published()->whereKeyNot($lead->getKey()));
        }
    }

    protected static function clearLeads(Builder $query): void
    {
        // Not through the model, as the posts themselves haven't been edited.
        $query->whereNotNull('lead_chosen_at')->toBase()->update(['lead_chosen_at' => null]);
    }

    protected function setLeadChosenAt(mixed $time): void
    {
        $this->setAttribute('lead_chosen_at', $time);
        static::query()->whereKey($this->getKey())->toBase()->update(['lead_chosen_at' => $this->getAttributes()['lead_chosen_at']]);
        $this->syncOriginalAttribute('lead_chosen_at');
    }

    /**
     * Other published posts, newest first. Those in the same category come before the rest.
     *
     * @return Collection<int, static>
     */
    public function related(int $limit = 3): Collection
    {
        return static::query()
            ->published()
            ->when($this->exists, fn (Builder $query) => $query->whereKeyNot($this->getKey()))
            ->when($this->category_id, fn (Builder $query, int|string $id) => $query
                ->orderByRaw('case when category_id = ? then 0 else 1 end', [$id]))
            ->latest('published_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function leadPhoto(): ?SelectedImage
    {
        return SelectedImage::from($this->lead_photo);
    }

    public function film(): ?Film
    {
        return Film::from($this->film_url);
    }

    /**
     * What editors see in the block editor. Posts from before it was turned on have one text
     * block, until they're saved with others.
     *
     * @return array<array{type: string, data: array<string, mixed>}>
     */
    public function editableBlocks(): array
    {
        return $this->content
            ?? (filled($this->body) ? [['type' => 'rich_text', 'data' => ['body' => $this->body]]] : []);
    }

    /**
     * The whole post for the `blocks` component, whether it was written with blocks or not.
     * Its main headings have IDs that `headings()` links to.
     *
     * @return array<array{type: string, data: array<string, mixed>}>
     */
    public function contentBlocks(): array
    {
        return (new Headings($this->editableBlocks()))->blocks;
    }

    /**
     * @return array<array{id: string, text: string}>
     */
    public function headings(): array
    {
        return (new Headings($this->editableBlocks()))->all();
    }

    /**
     * The headings to list under "In this issue". Empty if there are too few to need a list.
     *
     * @return array<array{id: string, text: string}>
     */
    public function inThisIssue(int $minimum = 3): array
    {
        $headings = $this->headings();

        return count($headings) >= $minimum ? $headings : [];
    }

    protected static function newFactory(): NewsPostFactory
    {
        return NewsPostFactory::new();
    }
}
