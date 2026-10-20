@php
    $roleName = $user->getRoleNames()->first() ?? $role ?? 'staff member';
    
    $formattedRole = match(strtolower($roleName)) {
        'eic'             => 'Editor-in-Chief (EIC)',
        'twg_coordinator' => 'TWG Coordinator',
        'twg_member'      => 'TWG Member',
        default           => ucwords(str_replace('_', ' ', $roleName)),
    };

    $actionUrl = url("/invite/accept?token={$token}&email=" . urlencode($user->email));
@endphp

<!-- Outer wrapper with a very light gray background to make the card float -->
<div style="background-color: #f8fafc; width: 100%; padding: 40px 0; min-height: 100vh; box-sizing: border-box; font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif;">
    
    <!-- Header (Outside the white box, matching the inspiration design) -->
    <div style="text-align: center; margin-bottom: 24px; padding: 0 20px;">
        <img src="{{ asset('images/logo.png') }}" alt="ManuSight Logo" style="height: 55px; width: auto; margin: 0 auto 8px auto; display: block;">
        
        <h1 style="color: #11244E; margin: 0 auto 4px auto; font-family: Georgia, 'Times New Roman', Times, serif; font-size: 28px; font-weight: 700; text-align: center; letter-spacing: 0.5px;">
            ManuSight
        </h1>
        
        <p style="color: #6b7280; margin: 0; font-size: 13px; font-weight: 600; text-align: center;">
            Academic Publishing Portal
        </p>
    </div>
    
    <!-- Main Content Card (Super smooth corners and soft shadow) -->
    <div style="max-width: 550px; margin: 0 auto; background-color: #ffffff; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 40px -10px rgba(17, 36, 78, 0.1); padding: 40px 32px;">
        
        <!-- Email Body Content -->
        <p style="color: #4b5563; font-size: 15px; line-height: 1.5; margin-top: 0; margin-bottom: 12px; font-weight: 600;">
            Hello {{ $user->first_name }},
        </p>
        
        <p style="color: #4b5563; font-size: 15px; line-height: 1.5; margin-top: 0; margin-bottom: 12px;">
            Welcome to ManuSight!
        </p>
        
        <p style="color: #4b5563; font-size: 15px; line-height: 1.5; margin-top: 0; margin-bottom: 32px;">
            You have been invited to join the <strong style="color: #11244E; font-family: Georgia, 'Times New Roman', Times, serif;">ManuSight</strong> publishing management system as a <strong style="color: #11244E;">{{ $formattedRole }}</strong>. Please click the button below to set up your password and activate your account.
        </p>
        
        <!-- Action Button (Thinner styling applied here) -->
        <div style="text-align: center; margin-bottom: 32px;">
            <a href="{{ $actionUrl }}" style="display: inline-block; background-color: #11244E; color: #ffffff; text-decoration: none; font-size: 15px; font-weight: 600; padding: 10px 32px; border-radius: 12px;">
                Set Up Your Password
            </a>
        </div>
        
        <!-- Subtle Footer inside the card -->
        <p style="color: #9ca3af; font-size: 13px; line-height: 1.5; margin-top: 0; margin-bottom: 24px; text-align: center;">
            If you did not expect this invitation, you can safely ignore this email.
        </p>
        
        <div style="border-top: 1px solid #f3f4f6; margin-top: 24px; padding-top: 24px; text-align: center;">
            <p style="color: #4b5563; font-size: 15px; margin-bottom: 0;">
                Thanks,<br>
                <strong style="color: #11244E; font-family: Georgia, 'Times New Roman', Times, serif; font-size: 16px; display: inline-block; margin-top: 4px;">The ManuSight Team</strong>
            </p>
        </div>
    </div>
    
    <!-- Footer outside the box -->
    <div style="text-align: center; margin-top: 32px; padding: 0 20px;">
        <p style="color: #9ca3af; font-size: 12px; margin: 0;">
            &copy; {{ date('Y') }} ManuSight. All rights reserved.
        </p>
    </div>
</div>