<?php

use App\Models\EmailList;
use App\Models\Subscriber;

use function Pest\Laravel\assertSoftDeleted;
use function Pest\Laravel\delete;

it('shoud be able to delete a subscriber from a list', function () {
    login();
    $subscriber = Subscriber::factory()->create();

    delete(route('subscribers.destroy', [
        'emailList' => $subscriber->emailList,
        'subscriber' => $subscriber,
    ]))->assertRedirect();

    assertSoftDeleted('subscribers', [
        'id' => $subscriber->id,
    ]);
});

it('should not delete a subscriber through another list', function () {
    login();
    $subscriber = Subscriber::factory()->create();
    $otherList = EmailList::factory()->create();

    delete(route('subscribers.destroy', [
        'emailList' => $otherList,
        'subscriber' => $subscriber,
    ]))->assertNotFound();

    expect($subscriber->refresh()->trashed())->toBeFalse();
});
