@component('mail::message')
# {{ trans('emails.hello_name', ['name' => $userName]) }}

{{ trans('emails.claim_profile_body', ['app_name' => config('app.name')]) }}

{{ trans('emails.claim_profile_choice') }}

@component('mail::button', ['url' => $url])
{{ trans('emails.claim_profile_button') }}
@endcomponent

{{ trans('emails.claim_profile_expiry', ['date' => $expiresAt]) }}

{{ trans('emails.claim_profile_privacy', ['url' => $privacyUrl]) }}
@endcomponent
