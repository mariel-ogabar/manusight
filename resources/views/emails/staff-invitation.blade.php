@component('mail::message')
# Hello {{ $user->first_name }},

You have been invited to join the ManuSight system. Please click the button below to set up your password and activate your account.

@component('mail::button', ['url' => url("/invite/accept?token={$token}&email=" . urlencode($user->email))])
Set Up Your Password
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent