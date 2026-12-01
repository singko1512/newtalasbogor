@props(['ticket'])
@php($badge = $ticket->priorityBadge())
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $badge['class'] }}">
    {{ $badge['label'] }}
</span>
