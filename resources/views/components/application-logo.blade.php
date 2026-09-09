<div class="flex items-center space-x-2">
    <!-- Kung may logo image sa public folder, halimbawa: public/images/logo.png -->
    @if(file_exists(public_path('images/logo.png')))
        <img src="{{ asset('images/logo.png') }}" alt="ManuSight Logo" class="h-12 w-auto">
    @endif
    <span class="text-2xl font-extrabold text-blue-600 tracking-wide">
        Manu<span class="text-gray-900">Sight</span>
    </span>
</div>