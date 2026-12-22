<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'Monthly Newsletter' => '<h1>What\'s new this month</h1><p>Here is a quick roundup of everything we shipped, plus a few tips to get more out of your account.</p><p><a href="https://example.com/blog">Read the full post</a></p>',
            'Product Launch' => '<h1>Say hello to something new 🚀</h1><p>We have been working on this for months and we can\'t wait for you to try it.</p><p><a href="https://example.com/launch">See what\'s new</a></p>',
            'Black Friday Sale' => '<h1>Our biggest sale of the year</h1><p>Up to <strong>50% off</strong> on all plans, this weekend only.</p><p><a href="https://example.com/pricing">Grab the deal</a></p>',
            'Welcome Series' => '<h1>Welcome aboard!</h1><p>Thanks for signing up. Here are three things you can do in the next five minutes.</p><p><a href="https://example.com/getting-started">Get started</a></p>',
            'Webinar Invitation' => '<h1>Join our live webinar</h1><p>Learn the strategies our best customers use to double their open rates.</p><p><a href="https://example.com/webinar">Save your seat</a></p>',
            'Customer Feedback' => '<h1>How are we doing?</h1><p>It takes less than two minutes and helps us build a better product for you.</p><p><a href="https://example.com/survey">Answer the survey</a></p>',
        ];

        foreach ($templates as $name => $body) {
            Template::factory()->create(compact('name', 'body'));
        }
    }
}
