@php
    $buttonLabel = $label ?? 'Hapus';
    $redirectTarget = $redirectTo ?? null;
@endphp

<form method="POST"
      action="{{ route('staff.tickets.destroy', $ticket) }}"
      data-confirm-submit="Hapus permanen e-tiket {{ $ticket->ticket_number }} ({{ $ticket->title }}) dari database?"
      class="inline">
    @csrf
    @method('DELETE')
    @if ($redirectTarget)
        <input type="hidden" name="_redirect" value="{{ $redirectTarget }}">
    @endif
    <button type="submit"
            class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:border-red-300 hover:bg-red-100 cursor-pointer">
        {{ $buttonLabel }}
    </button>
</form>
