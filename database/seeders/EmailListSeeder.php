<?php

namespace Database\Seeders;

use App\Models\EmailList;
use App\Models\Subscriber;
use Illuminate\Database\Seeder;

class EmailListSeeder extends Seeder
{
    public function run(): void
    {
        $lists = [
            'Newsletter Subscribers' => 180,
            'Customers' => 120,
            'Beta Testers' => 45,
            'Webinar Attendees' => 75,
            'Leads - Landing Page' => 150,
            'Inactive Users' => 60,
        ];

        foreach ($lists as $title => $subscribers) {
            EmailList::factory()
                ->has(Subscriber::factory()->count($subscribers))
                ->create(['title' => $title]);
        }
    }
}
