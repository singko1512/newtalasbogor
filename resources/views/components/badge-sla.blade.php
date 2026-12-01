@props(['ticket', 'threshold' => 80])
@php($badge = $ticket->slaBadge($threshold))
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $badge['class'] }}">
    {{ $badge['label'] }}
</span>
