<div class="gap-4 flex-col flex">
    <x-alert success no-icon :title="__('Your campaign was sent to :count subscribers of the list :list', ['count' => $query['total_subscribers'], 'list' => $campaign->emailList?->title])" />

    <div class="grid grid-cols-3 gap-5 text-white">
        <x-dashboard.card :heading="$query['total_openings']" subheading="{{ __('Opens') }}" />
        <x-dashboard.card :heading="$query['unique_openings']" subheading="{{ __('Unique Opens') }}" />
        <x-dashboard.card heading="{{ $query['openings_rate'] }}%" subheading="{{ __('Open Rate') }}" />
        <x-dashboard.card :heading="$query['total_clicks']" subheading="{{ __('Clicks') }}" />
        <x-dashboard.card :heading="$query['unique_clicks']" subheading="{{ __('Unique Clicks') }}" />
        <x-dashboard.card heading="{{ $query['clicks_rate'] }}%" subheading="{{ __('Click Rate') }}" />
    </div>
</div>