{{-- Sub-navigasi Data Tiket Layanan --}}
<div class="mb-5 flex flex-wrap items-center gap-2 border-b border-[#d6ded7] pb-3">
    <a href="{{ route('staff.tickets.index') }}"
       class="rounded-lg px-3.5 py-2 text-xs transition {{ request()->routeIs('staff.tickets.index') || request()->routeIs('staff.tickets.show') ? 'bg-[#1b4332] font-bold text-white shadow-2xs' : 'border border-[#cfd9d2] bg-white font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]' }}">
        Semua E-Tiket
    </a>
    <a href="{{ route('staff.tickets.incoming') }}"
       class="rounded-lg px-3.5 py-2 text-xs transition {{ request()->routeIs('staff.tickets.incoming') ? 'bg-[#1b4332] font-bold text-white shadow-2xs' : 'border border-[#cfd9d2] bg-white font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]' }}">
        Permohonan Masuk
    </a>
    <a href="{{ route('staff.tickets.my') }}"
       class="rounded-lg px-3.5 py-2 text-xs transition {{ request()->routeIs('staff.tickets.my') ? 'bg-[#1b4332] font-bold text-white shadow-2xs' : 'border border-[#cfd9d2] bg-white font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]' }}">
        Tugas Bidang Saya
    </a>
    <a href="{{ route('staff.assignments.index') }}"
       class="rounded-lg px-3.5 py-2 text-xs transition {{ request()->routeIs('staff.assignments.*') ? 'bg-[#1b4332] font-bold text-white shadow-2xs' : 'border border-[#cfd9d2] bg-white font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]' }}">
        Penugasan Teknisi
    </a>
    <a href="{{ route('staff.tickets.offtask') }}"
       class="rounded-lg px-3.5 py-2 text-xs transition {{ request()->routeIs('staff.tickets.offtask') ? 'bg-[#1b4332] font-bold text-white shadow-2xs' : 'border border-[#cfd9d2] bg-white font-semibold text-[#10231b] hover:border-[#1b4332] hover:bg-[#edf2ed]' }}">
        Riwayat Layanan (DB)
    </a>
</div>
