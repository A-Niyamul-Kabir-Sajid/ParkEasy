@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-white/5 border border-white/10 rounded-md shadow-sm text-white focus:border-[#6366f1] focus:ring-[#6366f1] text-sm py-2 px-3']) }}>
