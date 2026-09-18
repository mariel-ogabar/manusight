@php
    $roleName = $user->getRoleNames()->first() ?? $role ?? 'staff member';
    
    $formattedRole = match(strtolower($roleName)) {
        'eic'             => 'Editor-in-Chief (EIC)',
        'twg_coordinator' => 'TWG Coordinator',
        'twg_member'      => 'TWG Member',
        default           => ucwords(str_replace('_', ' ', $roleName)),
    };
@endphp

@component('mail::message')
# Hello {{ $user->first_name }},

Welcome to ManuSight!

You have been invited to join the **ManuSight** publishing management system as a **{{ $formattedRole }}**. 
Please click the button below to set up your password and activate your account.

If you did not expect this invitation, you can safely ignore this email.

@component('mail::button', ['url' => url("/invite/accept?token={$token}&email=" . urlencode($user->email))])
Set Up Your Password
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent