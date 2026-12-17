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
        if (categorySelect.disabled) {
            routingHint.classList.add('hidden');
            return;
        }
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

    // 11. Ticket Form Mode Switcher: Penjelasan Detail vs Bertanya ke Diskominfo
    const ticketTypeRadios = document.querySelectorAll('input[name="ticket_type"]');
    const questionPanel = document.querySelector('[data-question-panel]');
    const serviceCategoryGroup = document.querySelector('[data-service-category-group]');
    const serviceMetadataGroup = document.querySelector('[data-service-metadata-group]');
    if (ticketTypeRadios.length > 0 && questionPanel) {
        const sectionHeading = document.querySelector('[data-ticket-section-heading]');
        const modeBadge = document.querySelector('[data-ticket-mode-badge]');
        const titleLabelText = document.querySelector('[data-title-label-text]');
        const titleInput = document.getElementById('title');
        const locationInput = document.getElementById('location_detail');
        const urgencySelect = document.getElementById('urgency');
        const descLabelText = document.querySelector('[data-description-label-text]');
        const descInput = document.getElementById('description');
        const attachLabelText = document.querySelector('[data-attachment-label-text]');
        const attachRequiredMark = document.querySelector('[data-attachment-required-mark]');
        const attachInput = document.getElementById('attachments');
        const attachHelpText = document.querySelector('[data-attachment-help-text]');
        const submitBtn = document.querySelector('[data-ticket-submit-btn]');

        const applyTicketMode = () => {
            const checkedRadio = document.querySelector('input[name="ticket_type"]:checked');
            const isQuestion = checkedRadio?.value === 'incident';

            questionPanel.classList.toggle('hidden', !isQuestion);
            if (serviceCategoryGroup) {
                serviceCategoryGroup.classList.toggle('hidden', isQuestion);
            }
            if (serviceMetadataGroup) {
                serviceMetadataGroup.classList.toggle('hidden', isQuestion);
            }
            if (categorySelect instanceof HTMLSelectElement) {
                categorySelect.required = !isQuestion;
                categorySelect.disabled = isQuestion;
            }
            if (subcategorySelect instanceof HTMLSelectElement) {
                subcategorySelect.disabled = isQuestion;
            }
            if (locationInput instanceof HTMLInputElement) {
                locationInput.disabled = isQuestion;
            }
            if (urgencySelect instanceof HTMLSelectElement) {
                urgencySelect.required = !isQuestion;
                urgencySelect.disabled = isQuestion;
            }
            updateRoutingHint();

            if (sectionHeading) {
                sectionHeading.textContent = isQuestion
                    ? '2. Formulir Pertanyaan ke Pegawai Diskominfo'
                    : '2. Rincian Permohonan Layanan';
            }
            if (modeBadge) {
                modeBadge.textContent = isQuestion ? 'Mode Bertanya & Konsultasi' : 'Mode Pengajuan Layanan';
                modeBadge.classList.toggle('bg-[#fbf4e4]', isQuestion);
                modeBadge.classList.toggle('text-[#784f14]', isQuestion);
                modeBadge.classList.toggle('bg-[#edf2ed]', !isQuestion);
                modeBadge.classList.toggle('text-[#1b4332]', !isQuestion);
            }
            if (titleLabelText) {
                titleLabelText.textContent = isQuestion ? 'Judul Pertanyaan / Kendala' : 'Judul Pengajuan Layanan';
            }
            if (titleInput instanceof HTMLInputElement) {
                titleInput.placeholder = isQuestion
                    ? 'Contoh: Bagaimana syarat dan prosedur pengajuan subdomain baru?'
                    : 'Contoh: Pengajuan Domain baru simkes.dinkes.bogorkab.go.id';
            }
            if (descLabelText) {
                descLabelText.textContent = isQuestion ? 'Pertanyaan ke Pegawai Diskominfo' : 'Penjelasan Detail';
            }
            if (descInput instanceof HTMLTextAreaElement) {
                descInput.placeholder = isQuestion
                    ? 'Tuliskan pertanyaan lengkap Anda kepada pegawai Diskominfo atau kronologi kendala yang dialami...'
                    : 'Tuliskan penjelasan detail kebutuhan domain/hosting, spesifikasi layanan, atau target penggunaan aplikasi...';
            }
            if (attachLabelText) {
                attachLabelText.textContent = isQuestion
                    ? '3. Lampiran Screenshot / Dokumen (Opsional saat Bertanya)'
                    : '3. Dokumen Pendukung (Surat Permohonan / SK / Screenshot)';
            }
            if (attachRequiredMark) {
                attachRequiredMark.classList.toggle('hidden', isQuestion);
            }
            if (attachInput instanceof HTMLInputElement) {
                attachInput.required = !isQuestion;
            }
            if (attachHelpText) {
                attachHelpText.textContent = isQuestion
                    ? 'Opsional saat bertanya/konsultasi. Anda dapat melampirkan screenshot kendala atau dokumen pendukung (maks. 5 file, @ 5 MB).'
                    : 'Wajib melampirkan minimal 1 dokumen. Maksimal 5 file (PDF, JPG, PNG, DOC, DOCX, XLS, XLSX), masing-masing maks. 5 MB.';
            }
            if (submitBtn) {
                submitBtn.textContent = isQuestion ? 'Kirim Pertanyaan ke Diskominfo' : 'Kirim E-Tiket Permohonan';
            }
        };

        ticketTypeRadios.forEach((radio) => {
            radio.addEventListener('change', applyTicketMode);
        });
        applyTicketMode();

        document.querySelectorAll('[data-question-template]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const tplTitle = btn.getAttribute('data-template-title') || '';
                const tplBody = btn.getAttribute('data-template-body') || '';
                if (titleInput instanceof HTMLInputElement && !titleInput.value.trim()) {
                    titleInput.value = tplTitle;
                }
                if (descInput instanceof HTMLTextAreaElement) {
                    if (!descInput.value.trim()) {
                        descInput.value = tplBody;
                    }
                    descInput.focus();
                }
            });
        });
    }

    // Pop-up Tambah / Edit & Auto-Filter Kontekstual (Data Email & Data Website Instansi)
    const bindAutoFilterForm = ({
        formSelector,
        selectSelector,
        searchSelector,
        clearSelector,
        storageKey,
    }) => {
        const filterForm = document.querySelector(formSelector);
        if (!(filterForm instanceof HTMLFormElement)) return;

        const submitFilter = () => {
            if (typeof filterForm.requestSubmit === 'function') {
                filterForm.requestSubmit();
            } else {
                filterForm.submit();
            }
        };

        filterForm.querySelectorAll(selectSelector).forEach((select) => {
            select.addEventListener('change', submitFilter);
        });

        const searchInput = filterForm.querySelector(searchSelector);
        const searchClearBtn = filterForm.querySelector(clearSelector);
        if (searchInput instanceof HTMLInputElement) {
            if (window.sessionStorage.getItem(storageKey) === '1') {
                window.sessionStorage.removeItem(storageKey);
                searchInput.focus();
                const len = searchInput.value.length;
                searchInput.setSelectionRange(len, len);
            }

            let searchTimer = null;
            searchInput.addEventListener('input', () => {
                if (searchTimer !== null) {
                    window.clearTimeout(searchTimer);
                }
                searchTimer = window.setTimeout(() => {
                    window.sessionStorage.setItem(storageKey, '1');
                    submitFilter();
                }, 450);
            });

            searchInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    if (searchTimer !== null) {
                        window.clearTimeout(searchTimer);
                    }
                    window.sessionStorage.setItem(storageKey, '1');
                    submitFilter();
                }
            });
        }

        if (searchClearBtn instanceof HTMLButtonElement && searchInput instanceof HTMLInputElement) {
            searchClearBtn.addEventListener('click', () => {
                searchInput.value = '';
                window.sessionStorage.setItem(storageKey, '1');
                submitFilter();
            });
        }
    };

    const bindAdminCrudModal = ({
        modalId,
        formSelector,
        openTriggerSelector,
        closeTriggerSelector,
        titleSelector,
        dotSelector,
        errorSelector,
        fieldNames,
        defaultCreateTitle,
        focusFieldName,
        onOpenCreate,
    }) => {
        const modal = document.getElementById(modalId);
        const form = document.querySelector(formSelector);
        const openBtn = document.querySelector(openTriggerSelector);
        if (!modal || !(form instanceof HTMLFormElement)) return;

        const modalTitle = modal.querySelector(titleSelector);
        const modalDot = modal.querySelector(dotSelector);
        const closeButtons = modal.querySelectorAll(closeTriggerSelector);

        const closeModal = (cancelUrl) => {
            if (cancelUrl) {
                window.location.href = cancelUrl;
                return;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        closeButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                closeModal(btn.getAttribute('data-edit-cancel-url'));
            });
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                const primaryCloseBtn = modal.querySelector(closeTriggerSelector);
                closeModal(primaryCloseBtn?.getAttribute('data-edit-cancel-url') || null);
            }
        });

        if (openBtn instanceof HTMLButtonElement) {
            openBtn.addEventListener('click', () => {
                const storeAction = form.getAttribute('data-store-action');
                if (storeAction) {
                    form.setAttribute('action', storeAction);
                }
                form.querySelectorAll('input[name="_method"]').forEach((el) => el.remove());
                const editIdInput = form.querySelector('input[name="_edit_id"]');
                if (editIdInput instanceof HTMLInputElement) {
                    editIdInput.value = '';
                }
                fieldNames.forEach((fieldName) => {
                    const field = form.elements.namedItem(fieldName);
                    if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement) {
                        field.value = field.getAttribute('data-default-value') || '';
                    }
                });
                form.querySelectorAll(errorSelector).forEach((el) => el.remove());
                closeButtons.forEach((btn) => btn.removeAttribute('data-edit-cancel-url'));

                if (modalTitle) {
                    modalTitle.textContent = modalTitle.getAttribute('data-create-title') || defaultCreateTitle;
                }
                if (modalDot) {
                    modalDot.classList.remove('bg-[#b45309]');
                    modalDot.classList.add('bg-[#1b4332]');
                }

                if (typeof onOpenCreate === 'function') {
                    onOpenCreate(form);
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');

                const firstField = form.elements.namedItem(focusFieldName);
                if (firstField instanceof HTMLElement) {
                    firstField.focus();
                }
            });
        }
    };

    bindAutoFilterForm({
        formSelector: 'form[data-email-filter-form]',
        selectSelector: 'select[data-email-auto-filter]',
        searchSelector: 'input[data-email-search-input]',
        clearSelector: '[data-email-search-clear]',
        storageKey: 'talas_email_search_focus',
    });

    bindAdminCrudModal({
        modalId: 'email-crud-modal',
        formSelector: 'form[data-email-crud-form]',
        openTriggerSelector: '[data-email-create-open]',
        closeTriggerSelector: '[data-email-modal-close]',
        titleSelector: '[data-email-modal-title]',
        dotSelector: '[data-email-modal-dot]',
        errorSelector: '[data-email-field-error]',
        fieldNames: [
            'id_instansi',
            'data_name',
            'data_mail',
            'data_nip',
            'data_nik',
            'id_golongan',
            'data_jab',
            'data_phone',
            'comt_maildata',
        ],
        defaultCreateTitle: 'TAMBAH EMAIL',
        focusFieldName: 'id_instansi',
    });

    const websiteKecSelect = document.getElementById('website-form-kecamatan');
    const websiteKelSelect = document.getElementById('website-form-kelurahan');
    const syncWebsiteKelurahanOptions = (preserveSelection = true) => {
        if (!(websiteKecSelect instanceof HTMLSelectElement) || !(websiteKelSelect instanceof HTMLSelectElement)) {
            return;
        }
        const selectedKec = websiteKecSelect.value;
        const currentKel = preserveSelection ? websiteKelSelect.value : '';
        Array.from(websiteKelSelect.options).forEach((option, index) => {
            if (index === 0) {
                option.hidden = false;
                return;
            }
            const optKec = option.getAttribute('data-kec-id') || '';
            const matches = !selectedKec || optKec === selectedKec;
            option.hidden = !matches;
            option.disabled = !matches;
        });
        const selectedOption = websiteKelSelect.options[websiteKelSelect.selectedIndex];
        if (!currentKel || (selectedOption && selectedOption.disabled)) {
            websiteKelSelect.value = '';
        }
    };
    if (websiteKecSelect && websiteKelSelect) {
        websiteKecSelect.addEventListener('change', () => syncWebsiteKelurahanOptions(false));
        syncWebsiteKelurahanOptions(true);
    }

    bindAutoFilterForm({
        formSelector: 'form[data-website-filter-form]',
        selectSelector: 'select[data-website-auto-filter]',
        searchSelector: 'input[data-website-search-input]',
        clearSelector: '[data-website-search-clear]',
        storageKey: 'talas_website_search_focus',
    });

    bindAdminCrudModal({
        modalId: 'website-crud-modal',
        formSelector: 'form[data-website-crud-form]',
        openTriggerSelector: '[data-website-create-open]',
        closeTriggerSelector: '[data-website-modal-close]',
        titleSelector: '[data-website-modal-title]',
        dotSelector: '[data-website-modal-dot]',
        errorSelector: '[data-website-field-error]',
        fieldNames: [
            'name_instansi',
            'comt_instansi',
            'opd_web',
            'idx_kec',
            'idx_kel',
            'opd_webnote',
            'opd_oprnama',
            'opd_oprjab',
            'opd_oprtelp',
            'reg_thn',
            'web_form',
            'jum_konten',
            'jum_inovasi',
            'last_update',
            'portal_password',
        ],
        defaultCreateTitle: 'TAMBAH WEBSITE INSTANSI',
        focusFieldName: 'name_instansi',
        onOpenCreate: () => syncWebsiteKelurahanOptions(false),
    });

    const aplikasiInterfaceCheckboxes = Array.from(
        document.querySelectorAll('input[data-aplikasi-interface-checkbox]')
    );
    const getCheckboxLabelText = (checkbox) => checkbox.nextElementSibling?.textContent?.trim() || '';
    aplikasiInterfaceCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            if (!checkbox.checked) {
                return;
            }
            if (getCheckboxLabelText(checkbox) === 'Tidak Ada Interface') {
                aplikasiInterfaceCheckboxes.forEach((other) => {
                    if (other !== checkbox) {
                        other.checked = false;
                    }
                });
                return;
            }
            aplikasiInterfaceCheckboxes.forEach((other) => {
                if (getCheckboxLabelText(other) === 'Tidak Ada Interface') {
                    other.checked = false;
                }
            });
        });
    });

    const aplikasiInstansiSelect = document.getElementById('aplikasi-form-instansi');
    const aplikasiUserSelect = document.getElementById('aplikasi-form-user');
    const aplikasiStateSelect = document.getElementById('aplikasi-form-state');
    const aplikasiTindakLanjutSelect = document.getElementById('aplikasi-form-tindaklanjut');
    const setSelectIfHasOption = (selectEl, labelText) => {
        if (!(selectEl instanceof HTMLSelectElement)) {
            return;
        }
        const matched = Array.from(selectEl.options).find(
            (opt) => opt.textContent?.trim() === labelText || opt.value === labelText
        );
        if (matched) {
            selectEl.value = matched.value;
        }
    };

    if (aplikasiInstansiSelect instanceof HTMLSelectElement && aplikasiUserSelect instanceof HTMLSelectElement) {
        aplikasiInstansiSelect.addEventListener('change', () => {
            if (aplikasiUserSelect.value !== '') {
                return;
            }
            const selectedOption = aplikasiInstansiSelect.options[aplikasiInstansiSelect.selectedIndex];
            const instType = selectedOption?.getAttribute('data-instansi-type') || '';
            if (instType === 'KECAMATAN' || instType === 'KELURAHAN' || instType === 'DESA') {
                setSelectIfHasOption(aplikasiUserSelect, 'Kecamatan/Desa/Kelurahan');
            }
        });
    }

    if (aplikasiStateSelect instanceof HTMLSelectElement && aplikasiTindakLanjutSelect instanceof HTMLSelectElement) {
        aplikasiStateSelect.addEventListener('change', () => {
            const selectedStateLabel = aplikasiStateSelect.options[aplikasiStateSelect.selectedIndex]?.textContent?.trim() || '';
            if (selectedStateLabel === 'Aktif' && aplikasiTindakLanjutSelect.value === '') {
                setSelectIfHasOption(aplikasiTindakLanjutSelect, 'RUNNING APPLICATION');
            }
        });
    }

    bindAutoFilterForm({
        formSelector: 'form[data-aplikasi-filter-form]',
        selectSelector: 'select[data-aplikasi-auto-filter]',
        searchSelector: 'input[data-aplikasi-search-input]',
        clearSelector: '[data-aplikasi-search-clear]',
        storageKey: 'talas_aplikasi_search_focus',
    });

    bindAdminCrudModal({
        modalId: 'aplikasi-crud-modal',
        formSelector: 'form[data-aplikasi-crud-form]',
        openTriggerSelector: '[data-aplikasi-create-open]',
        closeTriggerSelector: '[data-aplikasi-modal-close]',
        titleSelector: '[data-aplikasi-modal-title]',
        dotSelector: '[data-aplikasi-modal-dot]',
        errorSelector: '[data-aplikasi-field-error]',
        fieldNames: [
            'id_instansi',
            'app_name',
            'app_desc',
            'app_year',
            'app_dev',
            'app_web',
            'app_smartcity',
            'app_siaspbe',
            'app_laypemdi',
            'app_anggaran',
            'app_mode',
            'app_host',
            'app_ip',
            'app_state',
            'app_user',
            'mod_apptype',
            'app_tindaklanjut',
            'pic_name',
            'pic_hp',
            'comt_webdata',
        ],
        defaultCreateTitle: 'TAMBAH APLIKASI',
        focusFieldName: 'id_instansi',
        onOpenCreate: (form) => {
            form.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
                if (checkbox instanceof HTMLInputElement) {
                    checkbox.checked = false;
                }
            });
        },
    });

    document.querySelectorAll('form[data-confirm-submit]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm-submit') || 'Lanjutkan tindakan ini?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});
