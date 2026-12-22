<?php

use App\Jobs\SendEmailsCampaignJob;
use App\Models\Campaign;
use App\Models\EmailList;
use App\Models\Template;
use Illuminate\Support\Facades\Bus;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    login();
    EmailList::factory()->create();
    $this->template = Template::factory()->create();
    $this->route = route('campaigns.create', ['tab' => 'schedule']);

    post(route('campaigns.create'), [
        'name' => 'Firts Campaign',
        'subject' => 'Subject',
        'email_list_id' => 1,
        'template_id' => 1,
        'track_click' => true,
        'track_open' => true,
    ]);

    Bus::fake();
});

test('all the data should be filled before entering the tab schedule', function () {
    get($this->route, ['referer' => $this->route])
        ->assertOk();

    session()->forget('campaigns::create');

    get($this->route, ['referer' => $this->route])
        ->assertRedirect(route('campaigns.create'));
});

test('when sending now it should just create the campaign', function () {
    post($this->route, ['send_when' => 'now'])
        ->assertSessionHasNoErrors();

    assertDatabaseCount('campaigns', 1);
});

test('when sending later the send at should be required', function () {
    post($this->route, ['send_when' => 'later'])
        ->assertSessionHasErrors(['sent_at' => __('validation.required', ['attribute' => 'sent at'])]);
});

test('campaign should be created when sending later', function () {
    post($this->route, ['send_when' => 'later', 'sent_at' => now()->addDays(6)])
        ->assertSessionHasNoErrors([
            'sent_at' => __('validation.after', ['attribute' => 'sent at', 'date' => 'today']),
        ]);

    assertDatabaseCount('campaigns', 1);
});

test('sent_at should be in the future', function () {
    post($this->route, ['send_when' => 'later', 'sent_at' => now()->subDays(6)])
        ->assertSessionHasErrors();
});

test('checking if the job is being queued', function () {
    post($this->route, ['send_when' => 'now']);

    Bus::assertDispatchedAfterResponse(SendEmailsCampaignJob::class);
});

test('after everything we should redirect to campaign index route', function () {
    post($this->route, ['send_when' => 'now'])
        ->assertRedirect(route('campaigns.index'));
});

test('the campaign keeps the tracking options and the schedule date', function () {
    $sentAt = now()->addDays(6)->startOfDay();

    post($this->route, ['send_when' => 'later', 'sent_at' => $sentAt->format('Y-m-d')])
        ->assertSessionHasNoErrors();

    $campaign = Campaign::query()->sole();

    expect($campaign)
        ->track_click->toBeTrue()
        ->track_open->toBeTrue()
        ->sent_at->toDateString()->toBe($sentAt->toDateString())
        ->body->toBe($this->template->body);
});
