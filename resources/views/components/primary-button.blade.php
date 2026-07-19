<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-primary-custom px-4 py-2 font-bold text-xs uppercase tracking-wider']) }}>
    {{ $slot }}
</button>
