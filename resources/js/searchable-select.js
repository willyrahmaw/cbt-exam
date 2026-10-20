/**
 * CBT Searchable Select Component for Alpine.js & Livewire
 * Memungkinkan setiap dropdown memiliki fitur pencarian real-time,
 * navigasi keyboard (Up/Down/Enter/Escape), serta sinkronisasi
 * dua arah dengan Livewire wire:model & wire:model.live.
 */
export function initSearchableSelect() {
    window.searchableSelect = function (config = {}) {
        return {
            open: false,
            search: '',
            selectedValue: '',
            selectedLabel: '',
            highlightedIndex: -1,
            disabled: false,
            placeholder: config.placeholder || '-- Pilih --',
            options: [],
            observer: null,

            init() {
                this.$nextTick(() => {
                    this.syncFromNative();
                });

                // Observasi perubahan DOM pada elemen select asli (misal saat Livewire merender ulang opsi)
                if (window.MutationObserver && this.$refs.nativeSelect) {
                    this.observer = new MutationObserver(() => {
                        this.syncFromNative();
                    });
                    this.observer.observe(this.$refs.nativeSelect, {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['value', 'selected', 'disabled']
                    });
                }

                // Sinkronisasi saat Livewire menyelesaikan siklus morph
                if (window.Livewire && window.Livewire.hook) {
                    window.Livewire.hook('morph.updated', ({ el }) => {
                        if (this.$refs && this.$refs.nativeSelect) {
                            if (el === this.$refs.nativeSelect || el.contains(this.$refs.nativeSelect)) {
                                this.syncFromNative();
                            }
                        }
                    });
                }
            },

            syncFromNative() {
                if (!this.$refs.nativeSelect) return;
                const sel = this.$refs.nativeSelect;
                this.disabled = !!sel.disabled;

                this.options = Array.from(sel.options).map((opt, idx) => ({
                    index: idx,
                    value: opt.value,
                    label: opt.text ? opt.text.trim() : '',
                    disabled: !!opt.disabled
                }));

                const curIdx = sel.selectedIndex;
                if (curIdx >= 0 && sel.options[curIdx]) {
                    this.selectedValue = sel.options[curIdx].value;
                    this.selectedLabel = sel.options[curIdx].text.trim();
                } else {
                    this.selectedValue = sel.value || '';
                    const match = this.options.find(o => o.value == this.selectedValue);
                    this.selectedLabel = match ? match.label : '';
                }
            },

            get filteredOptions() {
                if (!this.search || !this.search.trim()) {
                    return this.options;
                }
                const q = this.search.toLowerCase().trim();
                return this.options.filter(o => o.label.toLowerCase().includes(q));
            },

            toggleDropdown() {
                if (this.disabled) return;
                this.open = !this.open;
                if (this.open) {
                    this.syncFromNative();
                    this.search = '';
                    this.highlightedIndex = -1;
                    this.$nextTick(() => {
                        if (this.$refs.searchInput) {
                            this.$refs.searchInput.focus();
                        }
                    });
                }
            },

            closeDropdown() {
                this.open = false;
                this.search = '';
                this.highlightedIndex = -1;
            },

            chooseOption(opt) {
                if (!opt || opt.disabled) return;
                this.selectedValue = opt.value;
                this.selectedLabel = opt.label;

                if (this.$refs.nativeSelect) {
                    this.$refs.nativeSelect.value = opt.value;
                    // Trigger native event agar Livewire wire:model / wire:model.live segera menangkap nilai baru
                    this.$refs.nativeSelect.dispatchEvent(new Event('input', { bubbles: true }));
                    this.$refs.nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }

                this.closeDropdown();
            },

            highlightNext() {
                const list = this.filteredOptions;
                if (!list.length) return;
                this.highlightedIndex = (this.highlightedIndex + 1) % list.length;
                this.scrollHighlightedIntoView();
            },

            highlightPrev() {
                const list = this.filteredOptions;
                if (!list.length) return;
                this.highlightedIndex = (this.highlightedIndex - 1 + list.length) % list.length;
                this.scrollHighlightedIntoView();
            },

            selectHighlighted() {
                const list = this.filteredOptions;
                if (this.highlightedIndex >= 0 && this.highlightedIndex < list.length) {
                    this.chooseOption(list[this.highlightedIndex]);
                } else if (list.length === 1) {
                    this.chooseOption(list[0]);
                }
            },

            scrollHighlightedIntoView() {
                this.$nextTick(() => {
                    const listEl = this.$refs.optionsList;
                    if (!listEl) return;
                    const items = listEl.querySelectorAll('li[data-option-item]');
                    const el = items[this.highlightedIndex];
                    if (el) {
                        el.scrollIntoView({ block: 'nearest' });
                    }
                });
            }
        };
    };
}

// Inisialisasi otomatis jika dokumen siap
initSearchableSelect();
