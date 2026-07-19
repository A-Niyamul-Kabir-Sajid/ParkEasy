<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-secondary-custom px-4 py-2 font-bold text-xs uppercase tracking-wider']) }}>
    {{ $slot }}
</button>
