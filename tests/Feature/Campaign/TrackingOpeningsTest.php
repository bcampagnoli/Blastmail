<?php

use App\Mail\EmailCampaign;
use App\Models\Campaign;
use App\Models\CampaignMail;
use App\Models\EmailList;
use App\Models\Subscriber;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\get;

beforeEach(function () {
    $emailList = EmailList::factory()->has(Subscriber::factory()->count(3))->create();
    $this->campaign = Campaign::factory()->for($emailList)->create(['sent_at' => now()]);

    $this->mail = CampaignMail::query()->create([
        'openings' => 0,
        'campaign_id' => $this->campaign->id,
        'subscriber_id' => $emailList->subscribers->first()->id,
        'sent_at' => $this->campaign->sent_at,
    ]);

    $this->url = URL::signedRoute('tracking.openings', ['mail' => $this->mail]);
});

it('should increment openings on the database if the campaign is tracking openings', function () {
    $this->campaign->update(['track_open' => true]);

    get($this->url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/gif');

    expect($this->mail->refresh())->openings->toBe(1);
});

it('should not increment openings on the database if the campaign is not tracking openings', function () {
    $this->campaign->update(['track_open' => false]);

    get($this->url)->assertOk();

    expect($this->mail->refresh())->openings->toBe(0);
});

it('should refuse unsigned urls', function () {
    $this->campaign->update(['track_open' => true]);

    get(route('tracking.openings', ['mail' => $this->mail]))->assertForbidden();

    expect($this->mail->refresh())->openings->toBe(0);
});

test('the email has the tracking pixel when the campaign tracks openings', function () {
    $this->campaign->update(['track_open' => true]);

    $email = (new EmailCampaign($this->campaign, $this->mail))->render();

    expect($email)->toContain(e($this->url));
});

test('the email has no tracking pixel when the campaign does not track openings', function () {
    $this->campaign->update(['track_open' => false]);

    $email = (new EmailCampaign($this->campaign, $this->mail))->render();

    expect($email)->not->toContain('/t/'.$this->mail->id.'/o');
});
