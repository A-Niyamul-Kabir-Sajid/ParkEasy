@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-bold text-xs text-[#9ca3af] tracking-wide uppercase mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
