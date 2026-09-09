@component('mail::message')
# Hello {{ $user->first_name }},

Welcome to ManuSight!

You have been invited to join the **ManuSight** publishing management system as a staff member. 
Please click the button below to set up your password and activate your account.

If you did not expect this invitation, you can safely ignore this email.

@component('mail::button', ['url' => url("/invite/accept?token={$token}&email=" . urlencode($user->email))])
Set Up Your Password
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent