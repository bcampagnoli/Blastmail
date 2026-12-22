<?php

use App\Mail\EmailCampaign;
use App\Models\Campaign;
use App\Models\CampaignMail;
use App\Models\EmailList;
use App\Models\Subscriber;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $emailList = EmailList::factory()->has(Subscriber::factory()->count(3))->create();
    $this->campaign = Campaign::factory()->for($emailList)->create([
        'body' => '<div>Hello World<a href="http://www.google.com">Click here</a></div>',
        'sent_at' => now(),
    ]);

    $this->mail = CampaignMail::query()->create([
        'campaign_id' => $this->campaign->id,
        'subscriber_id' => $emailList->subscribers->first()->id,
        'sent_at' => $this->campaign->sent_at,
    ]);
});

test('links on the body should be replaced with a signed tracking link', function () {
    $this->campaign->update(['track_click' => true]);

    $body = (new EmailCampaign($this->campaign, $this->mail))->getBody();

    $expected = URL::signedRoute('tracking.clicks', ['mail' => $this->mail, 'f' => 'http://www.google.com']);

    expect($body)
        ->toContain('href="'.e($expected).'"')
        ->not->toContain('href="http://www.google.com"');
});

test('links are left untouched when the campaign does not track clicks', function () {
    $this->campaign->update(['track_click' => false]);

    $body = (new EmailCampaign($this->campaign, $this->mail))->getBody();

    expect($body)->toBe($this->campaign->body);
});
