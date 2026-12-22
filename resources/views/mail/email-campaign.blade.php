<x-mail::message>

{!! $body !!}

{{ __('Thanks') }},<br>
{{ config('app.name') }}
@if ($campaign->track_open)
<img src="{{ $openingsUrl }}" width="1" height="1" alt="" style="border:0;width:1px;height:1px;">
@endif
</x-mail::message>
