document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Drawer Toggle
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        });
    });
    backdrop?.addEventListener('click', () => {
        sidebar?.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    });

    // 2. Dropdown Menus (Notifications / User Menu)
    document.querySelectorAll('[data-dropdown-toggle]').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const targetId = trigger.getAttribute('data-dropdown-toggle');
            const target = targetId ? document.getElementById(targetId) : null;
            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
                if (menu !== target) menu.classList.add('hidden');
            });
            target?.classList.toggle('hidden');
        });
    });

    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element) || !e.target.closest('[data-dropdown-menu]')) {
            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => menu.classList.add('hidden'));
        }
    });

    // 3. Modals
    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalId = btn.getAttribute('data-modal-open');
            const modal = modalId ? document.getElementById(modalId) : null;
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('[data-modal]');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => menu.classList.add('hidden'));
            document.querySelectorAll('[data-modal].flex').forEach((modal) => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
        }
    });

    // 4. Dynamic Subcategory Loader on Create Ticket Form
    const categorySelect = document.getElementById('ticket-category-select');
    const subcategorySelect = document.getElementById('ticket-subcategory-select');
    const routingHint = document.getElementById('ticket-routing-hint');
    const routingUnitEl = routingHint ? routingHint.querySelector('[data-routing-unit]') : null;

    const updateRoutingHint = () => {
        if (!routingHint || !routingUnitEl || !categorySelect) return;
        const selectedSub = subcategorySelect?.options[subcategorySelect.selectedIndex];
        const subSpecialty = selectedSub?.getAttribute('data-specialty');
        const selectedCat = categorySelect.options[categorySelect.selectedIndex];
        const catUnit = selectedCat?.getAttribute('data-default-unit');
        const target = subSpecialty || catUnit || '';

        if (categorySelect.value && target) {
            routingUnitEl.textContent = target;
            routingHint.classList.remove('hidden');
        } else {
            routingHint.classList.add('hidden');
        }
    };

    if (categorySelect && subcategorySelect) {
        const loadSubcategories = async (categoryId, preselectedId = '') => {
            subcategorySelect.innerHTML = '<option value="">Memuat subkategori...</option>';
            updateRoutingHint();
            if (!categoryId) {
                subcategorySelect.innerHTML = '<option value="">-- Pilih Kategori Terlebih Dahulu --</option>';
                return;
            }
            try {
                const res = await fetch(`/pegawai/lookup/categories/${categoryId}/subcategories`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                const items = data.subcategories || [];
                subcategorySelect.innerHTML = '<option value="">-- Pilih Subkategori (Opsional) --</option>';
                items.forEach((sub) => {
                    const option = document.createElement('option');
                    option.value = String(sub.id);
                    option.textContent = sub.name;
                    if (sub.default_specialty) {
                        option.setAttribute('data-specialty', sub.default_specialty);
                    }
                    if (String(sub.id) === String(preselectedId)) {
                        option.selected = true;
                    }
                    subcategorySelect.appendChild(option);
                });
                updateRoutingHint();
            } catch {
                subcategorySelect.innerHTML = '<option value="">-- Gagal memuat subkategori --</option>';
            }
        };

        categorySelect.addEventListener('change', (e) => {
            loadSubcategories(e.target.value);
        });

        subcategorySelect.addEventListener('change', updateRoutingHint);

        const initialCategory = categorySelect.value;
        const initialSubcategory = subcategorySelect.getAttribute('data-selected') || '';
        if (initialCategory) {
            loadSubcategories(initialCategory, initialSubcategory);
        } else {
            updateRoutingHint();
        }
    }

    // 5. File Upload List Preview
    document.querySelectorAll('[data-file-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const previewId = input.getAttribute('data-file-preview');
            const previewBox = previewId ? document.getElementById(previewId) : null;
            if (!previewBox) return;
            previewBox.innerHTML = '';
            const files = Array.from(input.files || []);
            files.forEach((file) => {
                const sizeKb = (file.size / 1024).toFixed(1);
                const chip = document.createElement('div');
                chip.className = 'flex items-center justify-between rounded-lg border border-[#d6ded7] bg-white px-3 py-1.5 text-xs text-[#10231b]';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate font-medium';
                nameSpan.textContent = file.name;
                const sizeSpan = document.createElement('span');
                sizeSpan.className = 'ml-3 shrink-0 text-[#3f5249] tabular-nums';
                sizeSpan.textContent = `${sizeKb} KB`;
                chip.appendChild(nameSpan);
                chip.appendChild(sizeSpan);
                previewBox.appendChild(chip);
            });
        });
    });

    // 6. Interactive Star Rating Picker
    document.querySelectorAll('[data-rating-picker]').forEach((picker) => {
        const input = picker.querySelector('input[name="score"]');
        const stars = picker.querySelectorAll('[data-star-value]');
        const updateStars = (val) => {
            stars.forEach((star) => {
                const sVal = Number(star.getAttribute('data-star-value'));
                if (sVal <= val) {
                    star.classList.remove('text-slate-300');
                    star.classList.add('text-amber-400');
                } else {
                    star.classList.remove('text-amber-400');
                    star.classList.add('text-slate-300');
                }
            });
        };

        stars.forEach((star) => {
            star.addEventListener('click', () => {
                const val = Number(star.getAttribute('data-star-value'));
                if (input) input.value = String(val);
                updateStars(val);
            });
        });
    });

    // 7. Staff Reply vs Internal Note Mode Switcher
    const replyModeRadios = document.querySelectorAll('input[name="is_internal_note"]');
    const replyBox = document.getElementById('staff-reply-box');
    const replySubmitBtn = document.getElementById('staff-reply-submit');
    const internalBanner = document.getElementById('internal-note-banner');
    if (replyModeRadios.length > 0 && replyBox) {
        replyModeRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                const isInternal = radio.value === '1' && radio.checked;
                if (isInternal) {
                    replyBox.classList.remove('border-[#d6ded7]', 'bg-[#f8faf8]');
                    replyBox.classList.add('border-amber-300', 'bg-amber-50/60');
                    internalBanner?.classList.remove('hidden');
                    if (replySubmitBtn) {
                        replySubmitBtn.textContent = 'Simpan Catatan Internal';
                        replySubmitBtn.classList.remove('bg-[#1b4332]', 'hover:bg-[#143325]');
                        replySubmitBtn.classList.add('bg-amber-600', 'hover:bg-amber-700');
                    }
                } else {
                    replyBox.classList.add('border-[#d6ded7]', 'bg-[#f8faf8]');
                    replyBox.classList.remove('border-amber-300', 'bg-amber-50/60');
                    internalBanner?.classList.add('hidden');
                    if (replySubmitBtn) {
                        replySubmitBtn.textContent = 'Kirim Jawaban ke Instansi';
                        replySubmitBtn.classList.add('bg-[#1b4332]', 'hover:bg-[#143325]');
                        replySubmitBtn.classList.remove('bg-amber-600', 'hover:bg-amber-700');
                    }
                }
            });
        });
    }

    // 8. Collapsible Sidebar Submenus
    document.querySelectorAll('[data-sidebar-submenu]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const targetId = toggle.getAttribute('data-sidebar-submenu');
            const target = targetId ? document.getElementById(targetId) : null;
            if (!target) return;

            const isHidden = target.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
            const chevron = toggle.querySelector('[data-submenu-chevron]');
            if (chevron) {
                chevron.classList.toggle('rotate-180', !isHidden);
            }
        });
    });

    // 9. Reusable Admin Database Record Detail Modal
    const adminModal = document.getElementById('admin-record-modal');
    if (adminModal) {
        const titleEl = adminModal.querySelector('[data-admin-modal-title]');
        const subtitleEl = adminModal.querySelector('[data-admin-modal-subtitle]');
        const fieldsEl = adminModal.querySelector('[data-admin-modal-fields]');
        const linkEl = adminModal.querySelector('[data-admin-modal-link]');

        document.querySelectorAll('[data-admin-detail-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const raw = btn.getAttribute('data-admin-detail');
                if (!raw) return;

                let payload;
                try {
                    payload = JSON.parse(raw);
                } catch {
                    return;
                }

                if (titleEl) titleEl.textContent = payload.title || 'Detail Data';
                if (subtitleEl) subtitleEl.textContent = payload.subtitle || '';

                if (fieldsEl) {
                    fieldsEl.innerHTML = '';
                    (payload.fields || []).forEach((field) => {
                        const row = document.createElement('div');
                        row.className = 'rounded-lg border border-[#e5ebe6] bg-[#f8faf8] px-3.5 py-2.5';
                        const dt = document.createElement('dt');
                        dt.className = 'text-[11px] font-semibold text-[#3f5249]';
                        dt.textContent = field.label || '-';
                        const dd = document.createElement('dd');
                        dd.className = 'mt-0.5 break-words text-xs font-semibold text-[#10231b]';
                        dd.textContent = field.value || '-';
                        row.appendChild(dt);
                        row.appendChild(dd);
                        fieldsEl.appendChild(row);
                    });
                }

                if (linkEl instanceof HTMLAnchorElement) {
                    if (payload.url) {
                        linkEl.href = payload.url;
                        linkEl.classList.remove('hidden');
                        linkEl.classList.add('inline-flex');
                    } else {
                        linkEl.classList.add('hidden');
                        linkEl.classList.remove('inline-flex');
                    }
                }

                adminModal.classList.remove('hidden');
                adminModal.classList.add('flex');
            });
        });
    }

    // 10. Copy Email / Identifier Helper
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text') || '';
            if (!text || !navigator.clipboard) return;
            try {
                await navigator.clipboard.writeText(text);
                const originalLabel = btn.getAttribute('data-copy-label') || 'Salin';
                btn.textContent = 'Disalin';
                setTimeout(() => {
                    btn.textContent = originalLabel;
                }, 1400);
            } catch {
                // Ignore clipboard permission denials silently
            }
        });
    });
});
