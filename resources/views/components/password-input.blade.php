@props([
    'id' => 'password',
    'name' => 'password',
    'disabled' => false,
    'hasLeadingIcon' => false,
])

<div class="relative" data-password-wrapper>
    @if($hasLeadingIcon)
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
            {{ $leadingIcon ?? '' }}
        </span>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="password"
        @disabled($disabled)
        {{ $attributes->merge([
            'class' => 'block w-full rounded-xl border-gray-300 bg-white py-2.5 text-sm text-gray-900 placeholder-gray-400 shadow-theme-xs transition duration-150 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 ' . ($hasLeadingIcon ? 'pl-10 ' : 'pl-3.5 ') . 'pr-11',
        ]) }}
    />

    <button
        type="button"
        data-password-toggle
        aria-label="{{ __('Show password') }}"
        aria-pressed="false"
        title="{{ __('Show password') }}"
        onclick="
            const wrapper = this.closest('[data-password-wrapper]');
            const input = wrapper && wrapper.querySelector('input');
            if (!input) return;
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            this.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            this.setAttribute('aria-label', reveal ? '{{ __('Hide password') }}' : '{{ __('Show password') }}');
            this.setAttribute('title', reveal ? '{{ __('Hide password') }}' : '{{ __('Show password') }}');
            this.querySelector('[data-eye-open]').classList.toggle('hidden', reveal);
            this.querySelector('[data-eye-closed]').classList.toggle('hidden', !reveal);
        "
        class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-gray-400 transition hover:text-brand-600 focus:outline-none focus:text-brand-600"
    >
        {{-- Eye icon (visible when password is hidden) --}}
        <svg data-eye-open class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>

        {{-- Eye-off icon (visible when password is shown) --}}
        <svg data-eye-closed class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.477 10.477a3 3 0 104.243 4.243" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a9.97 9.97 0 01-1.563 3.029m-2.14 2.14A9.956 9.956 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.974 9.974 0 012.517-4.034" />
        </svg>
    </button>
</div>
