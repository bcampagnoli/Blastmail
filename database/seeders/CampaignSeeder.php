<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\EmailList;
use App\Models\Template;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        // [name, subject, email list, template, days from now (negative = already sent), deleted]
        $campaigns = [
            ['October Newsletter', 'What we shipped in October', 'Newsletter Subscribers', 'Monthly Newsletter', -40, false],
            ['Product Launch: Automations', 'Meet Automations 🚀', 'Customers', 'Product Launch', -21, false],
            ['Black Friday 2025', 'Up to 50% off, this weekend only', 'Leads - Landing Page', 'Black Friday Sale', -14, false],
            ['Welcome - Beta Program', 'Welcome to the beta!', 'Beta Testers', 'Welcome Series', -10, false],
            ['Webinar: Better Open Rates', 'Live webinar this Thursday', 'Webinar Attendees', 'Webinar Invitation', -5, false],
            ['Win-back Campaign', 'We miss you', 'Inactive Users', 'Customer Feedback', -3, false],
            ['November Newsletter', 'What we shipped in November', 'Newsletter Subscribers', 'Monthly Newsletter', -1, false],
            ['Old Promo (draft)', 'Spring sale', 'Customers', 'Black Friday Sale', -60, true],
            ['NPS Survey Q4', 'How are we doing?', 'Customers', 'Customer Feedback', 7, false],
            ['December Newsletter', 'Our year in review', 'Newsletter Subscribers', 'Monthly Newsletter', 14, false],
        ];

        foreach ($campaigns as [$name, $subject, $list, $template, $days, $deleted]) {
            $template = Template::query()->where('name', $template)->firstOrFail();
            $sentAt = now()->addDays($days)->setTime(9, 0);

            Campaign::factory()
                ->when($deleted, fn ($factory) => $factory->trashed())
                ->create([
                    'name' => $name,
                    'subject' => $subject,
                    'email_list_id' => EmailList::query()->where('title', $list)->firstOrFail()->id,
                    'template_id' => $template->id,
                    'body' => $template->body,
                    'track_click' => true,
                    'track_open' => true,
                    'sent_at' => $sentAt,
                    'created_at' => $sentAt->copy()->subDays(2),
                    'updated_at' => $sentAt->copy()->subDays(2),
                ]);
        }
    }
}
