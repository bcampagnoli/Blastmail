<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignMail;
use Illuminate\Database\Seeder;

class CampaignMailSeeder extends Seeder
{
    /**
     * Simulate delivery and engagement for the campaigns that were already sent.
     */
    public function run(): void
    {
        Campaign::query()
            ->where('sent_at', '<=', now())
            ->with('emailList.subscribers')
            ->get()
            ->each(function (Campaign $campaign) {
                // Each campaign gets its own "performance" so the dashboards look different.
                $openRate = fake()->numberBetween(25, 65);
                $clickRate = fake()->numberBetween(15, 45); // of the people who opened

                $rows = $campaign->emailList->subscribers->map(function ($subscriber) use ($campaign, $openRate, $clickRate) {
                    $opened = fake()->boolean($openRate);
                    $clicked = $opened && fake()->boolean($clickRate);

                    return [
                        'campaign_id' => $campaign->id,
                        'subscriber_id' => $subscriber->id,
                        'sent_at' => $campaign->sent_at,
                        'openings' => $opened ? fake()->numberBetween(1, 5) : 0,
                        'clicks' => $clicked ? fake()->numberBetween(1, 3) : 0,
                        'created_at' => $campaign->sent_at,
                        'updated_at' => $campaign->sent_at,
                    ];
                });

                $rows->chunk(500)->each(fn ($chunk) => CampaignMail::query()->insert($chunk->all()));
            });
    }
}
