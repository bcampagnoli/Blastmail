<?php

namespace App\Http\Requests;

use App\Models\Template;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class CampaignStoreRequest extends FormRequest
{
    /** Fields that are kept in the session while the user walks through the wizard. */
    private const FIELDS = [
        'name' => null,
        'subject' => null,
        'email_list_id' => null,
        'template_id' => null,
        'body' => null,
        'track_click' => null,
        'track_open' => null,
        'sent_at' => null,
        'send_when' => 'now',
    ];

    /** Fields that end up in the campaigns table. */
    private const PERSISTED = [
        'name',
        'subject',
        'email_list_id',
        'template_id',
        'body',
        'track_click',
        'track_open',
        'sent_at',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tab = $this->route('tab');
        $rules = [];

        // Only known fields are taken from the request.
        $input = array_merge(self::FIELDS, $this->only(array_keys(self::FIELDS)));

        if (blank($tab)) {
            $rules = [
                'name' => ['required', 'max:255'],
                'subject' => ['required', 'max:40'],
                'email_list_id' => ['required', 'exists:email_lists,id'],
                'template_id' => ['required', 'exists:templates,id'],
            ];
        }

        if ($tab === 'template') {
            $rules = ['body' => ['required']];
        }

        if ($tab === 'schedule') {
            if ($input['send_when'] === 'now') {
                $input['sent_at'] = now()->format('Y-m-d H:i:s');
            } elseif ($input['send_when'] === 'later') {
                $rules['sent_at'] = ['required', 'date', 'after:today'];
            } else {
                $rules['send_when'] = ['required', 'in:now,later'];
            }
        }

        $this->syncSession($input);

        return $rules;
    }

    /**
     * Merge the submitted values into the wizard state stored in the session.
     */
    private function syncSession(array $input): void
    {
        $session = array_merge(self::FIELDS, session('campaigns::create', []));

        foreach ($input as $key => $value) {
            if (filled($value)) {
                $session[$key] = $value;
            }
        }

        // Pre-fill the body with the chosen template the first time.
        if (filled($session['template_id']) && blank($session['body'])) {
            $session['body'] = Template::query()->find($session['template_id'])?->body;
        }

        session()->put('campaigns::create', $session);
    }

    public function attributes(): array
    {
        return [
            'email_list_id' => 'email list',
            'template_id' => 'template',
        ];
    }

    /**
     * The campaign data collected so far, ready to be persisted.
     */
    public function getData(): array
    {
        $data = Arr::only(session('campaigns::create', []), self::PERSISTED);

        $data['track_click'] = (bool) ($data['track_click'] ?? false);
        $data['track_open'] = (bool) ($data['track_open'] ?? false);

        return $data;
    }

    /**
     * Where to go after each step of the wizard.
     */
    public function getToRoute(): string
    {
        return match ($this->route('tab')) {
            'template' => route('campaigns.create', ['tab' => 'schedule']),
            'schedule' => route('campaigns.index'),
            default => route('campaigns.create', ['tab' => 'template']),
        };
    }
}
