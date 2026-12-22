<?php

namespace App\Http\Controllers;

use App\Http\Requests\CampaignShowRequest;
use App\Http\Requests\CampaignStoreRequest;
use App\Jobs\SendEmailsCampaignJob;
use App\Models\Campaign;
use App\Models\EmailList;
use App\Models\Template;
use Illuminate\Database\Eloquent\Builder;

class CampaignController extends Controller
{
    public function index()
    {
        $search = request()->get('search');
        $withTrashed = request()->get('withTrashed', false);

        $campaigns = Campaign::query()
            ->when($withTrashed, fn (Builder $query) => $query->withTrashed())
            ->when($search, function (Builder $query, $search) {
                $query->where(function (Builder $query) use ($search) {
                    if (is_numeric($search)) {
                        $query->where('id', $search);
                    }

                    $query->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->paginate(5)
            ->appends(compact('search', 'withTrashed'));

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'search' => $search,
            'withTrashed' => $withTrashed,
        ]);
    }

    public function show(CampaignShowRequest $request, Campaign $campaign, ?string $what = null)
    {
        if ($redirect = $request->checkWhat()) {
            return $redirect;
        }

        $search = $request->get('search');

        $query = $campaign->mails()
            ->when($what === 'statistics', fn (Builder $query) => $query->statistics())
            ->when($what === 'open', fn (Builder $query) => $query->openings($search))
            ->when($what === 'clicked', fn (Builder $query) => $query->clicked($search))
            ->simplePaginate(5)
            ->withQueryString();

        if ($what === 'statistics') {
            $query = $query->first()->toArray();
        }

        return view('campaigns.show', compact('campaign', 'what', 'search', 'query'));
    }

    public function create(?string $tab = null)
    {
        $data = array_merge([
            'name' => null,
            'subject' => null,
            'email_list_id' => null,
            'template_id' => null,
            'body' => null,
            'track_click' => null,
            'track_open' => null,
            'sent_at' => null,
            'send_when' => 'now',
        ], session('campaigns::create', []));

        $extra = [];

        // Setup tab
        if (blank($tab)) {
            $extra['emailLists'] = EmailList::select(['id', 'title'])->orderBy('title')->get();
            $extra['templates'] = Template::select(['id', 'name'])->orderBy('name')->get();
        }

        // Schedule tab
        if ($tab === 'schedule') {
            $extra['countEmails'] = filled($data['email_list_id'])
                ? EmailList::find($data['email_list_id'])?->subscribers()->count()
                : 0;

            $extra['template'] = filled($data['template_id'])
                ? Template::find($data['template_id'])?->name
                : null;
        }

        return view('campaigns.create', array_merge($extra, [
            'tab' => $tab,
            'form' => match ($tab) {
                'template' => '_template',
                'schedule' => '_schedule',
                default => '_config',
            },
            'data' => $data,
        ]));
    }

    public function store(CampaignStoreRequest $request, ?string $tab = null)
    {
        $data = $request->getData();

        if ($tab === 'schedule') {
            $campaign = Campaign::create($data);
            SendEmailsCampaignJob::dispatchAfterResponse($campaign);

            session()->forget('campaigns::create');

            return redirect($request->getToRoute())
                ->with('message', __('Campaign successfully created!'));
        }

        // Keep the wizard state, but never carry the schedule date between steps.
        session()->put('campaigns::create', array_merge(
            session('campaigns::create', []),
            [
                'body' => $data['body'] ?? Template::find($data['template_id'] ?? null)?->body,
                // Checkboxes only exist on the setup tab: an unchecked box is not sent at all.
                'track_click' => blank($tab) ? $request->boolean('track_click') : $data['track_click'],
                'track_open' => blank($tab) ? $request->boolean('track_open') : $data['track_open'],
                'sent_at' => null,
            ]
        ));

        return redirect($request->getToRoute());
    }

    public function destroy(Campaign $campaign)
    {
        $campaign->delete();

        return back()->with('message', __('Campaign successfully deleted!'));
    }

    public function restore(Campaign $campaign)
    {
        $campaign->restore();

        return back()->with('message', __('Campaign successfully restored!'));
    }
}
