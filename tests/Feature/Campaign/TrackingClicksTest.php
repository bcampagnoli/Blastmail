<?php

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
        'clicks' => 0,
        'campaign_id' => $this->campaign->id,
        'subscriber_id' => $emailList->subscribers->first()->id,
        'sent_at' => $this->campaign->sent_at,
    ]);

    $this->url = URL::signedRoute('tracking.clicks', ['mail' => $this->mail, 'f' => 'http://www.google.com']);
});

it('should increment clicks on the database if the campaign is tracking clicks', function () {
    $this->campaign->update(['track_click' => true]);

    get($this->url)->assertRedirect('http://www.google.com');

    expect($this->mail->refresh())->clicks->toBe(1);
});

it('should not increment clicks but still redirect if the campaign is not tracking clicks', function () {
    $this->campaign->update(['track_click' => false]);

    get($this->url)->assertRedirect('http://www.google.com');

    expect($this->mail->refresh())->clicks->toBe(0);
});

it('should still track clicks of a deleted campaign', function () {
    $this->campaign->update(['track_click' => true]);
    $this->campaign->delete();

    get($this->url)->assertRedirect('http://www.google.com');

    expect($this->mail->refresh())->clicks->toBe(1);
});

it('should refuse unsigned urls', function () {
    $this->campaign->update(['track_click' => true]);

    get(route('tracking.clicks', ['mail' => $this->mail, 'f' => 'http://www.google.com']))
        ->assertForbidden();

    expect($this->mail->refresh())->clicks->toBe(0);
});

it('should not be usable as an open redirect', function () {
    $tampered = str_replace(urlencode('http://www.google.com'), urlencode('https://evil.example'), $this->url);

    get($tampered)->assertForbidden();
});
