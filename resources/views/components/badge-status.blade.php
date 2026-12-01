@props(['ticket'])
@php($badge = $ticket->statusBadge())
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $badge['class'] }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $badge['dot'] }}"></span>
    {{ $badge['label'] }}
</span>
