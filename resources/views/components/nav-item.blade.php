@props(['href', 'active' => false, 'label', 'badge' => 0])

<a href="{{ $href }}"
   class="talas-transition group flex items-center justify-between rounded-lg px-3 py-2 text-[13px] {{ $active ? 'bg-[#1b4332] text-white font-bold shadow-xs ring-1 ring-white/20 border-l-2 border-[#d49b35]' : 'font-medium text-[#d6ded7] hover:bg-white/10 hover:text-white' }}">
    <span class="flex items-center gap-2.5 min-w-0">
        <span class="shrink-0 transition-colors {{ $active ? 'text-[#d49b35]' : 'text-[#a3b8ad] group-hover:text-white' }}">
            {{ $slot }}
        </span>
        <span class="truncate">{{ $label }}</span>
    </span>
    @if ((int) $badge > 0)
        <span class="ml-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[10px] font-bold tabular-nums {{ $active ? 'bg-[#d49b35] text-[#0b2017]' : 'bg-[#1b4332] text-white ring-1 ring-white/20' }}">
            {{ $badge > 99 ? '99+' : $badge }}
        </span>
    @endif
</a>
