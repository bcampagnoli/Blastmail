<?php

use App\Models\Template;
use Illuminate\Support\Js;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\put;

beforeEach(function () {
    login();

    $this->template = Template::factory()->create([
        'name' => 'Template Master',
        'body' => '<span>Hello World!</span>',
    ]);
    $this->route = route('templates.update', $this->template);
});

it('should be able to update a template', function () {
    put($this->route, [
        'name' => 'Changing Template',
        'body' => '<span>Has changed</span>',
    ])
        ->assertRedirect()
        ->assertSessionHas('message', __('Template successfully updated!'));

    assertDatabaseHas('templates', [
        'id' => $this->template->id,
        'name' => 'Changing Template',
        'body' => '<span>Has changed</span>',
    ]);
});

test('name should be required', function () {
    put($this->route, [
        'name' => null,
        'body' => '<span>Hello World!</span>',
    ])
        ->assertSessionHasErrors(['name' => __('validation.required', ['attribute' => 'name'])]);
});

test('name should have a max of 255 characters', function () {
    put($this->route, [
        'name' => str_repeat('*', 256),
        'body' => '<span>Hello World!</span>',
    ])
        ->assertSessionHasErrors(['name' => __('validation.max.string', ['attribute' => 'name', 'max' => 255])]);
});

test('body should be required', function () {
    put($this->route, [
        'name' => 'Joe Doe',
        'body' => null,
    ])
        ->assertSessionHasErrors(['body' => __('validation.required', ['attribute' => 'body'])]);
});

it('should safely pass a body with quotes and line breaks to the editor', function () {
    $body = "<h1>What's new</h1>\n<p>It's \"great\"</p>";
    $this->template->update(['body' => $body]);

    get(route('templates.edit', $this->template))
        ->assertOk()
        ->assertSee(Js::from($body), false);
});
