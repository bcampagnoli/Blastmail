<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignMail extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'subscriber_id',
        'sent_at',
        'clicks',
        'openings',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function scopeStatistics(Builder $query): Builder
    {
        return $query->selectRaw('
                count(subscriber_id) as total_subscribers
                , sum(openings) as total_openings
                , count(case when openings > 0 then subscriber_id end) as unique_openings
                , round((cast(count(case when openings > 0 then subscriber_id end) as float) / cast((count(subscriber_id)) as float)) * 100) as openings_rate
                , sum(clicks) as total_clicks
                , count(case when clicks > 0 then subscriber_id end) as unique_clicks
                , round((cast(count(case when clicks > 0 then subscriber_id end) as float) / cast((count(subscriber_id)) as float)) * 100) as clicks_rate
            ');
    }

    public function scopeOpenings(Builder $query, ?string $search = null): Builder
    {
        return $query->with('subscriber')
            ->when($search, fn (Builder $query) => $this->applySearch($query, $search, 'openings'))
            ->orderByDesc('openings');
    }

    public function scopeClicked(Builder $query, ?string $search = null): Builder
    {
        return $query->with('subscriber')
            ->when($search, fn (Builder $query) => $this->applySearch($query, $search, 'clicks'))
            ->orderByDesc('clicks');
    }

    /**
     * Search by subscriber name/email or, when numeric, by the counter column.
     * Everything is grouped so it never escapes the campaign constraint.
     */
    private function applySearch(Builder $query, string $search, string $counter): Builder
    {
        return $query->where(function (Builder $query) use ($search, $counter) {
            $query->whereHas('subscriber', fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            );

            if (is_numeric($search)) {
                $query->orWhere($counter, (int) $search);
            }
        });
    }

    public function campaign()
    {
        // Mails of a deleted campaign can still be opened/clicked by recipients.
        return $this->belongsTo(Campaign::class)->withTrashed();
    }

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }
}
