@if (($layout ?? 'layouts.portal') === 'layouts.admin')
    @push('styles')
        <style>
            .print-only {
                display: none;
            }
            @media print {
                @page {
                    size: 330mm 215mm;
                    margin: 1cm;
                }
                .print-only {
                    display: block !important;
                }
                .print-only-grid {
                    display: grid !important;
                }
                html, body {
                    height: auto !important;
                    overflow: visible !important;
                    background: #fff !important;
                    color: #000 !important;
                    font-size: 9pt !important;
                    print-color-adjust: exact;
                    -webkit-print-color-adjust: exact;
                }
                .h-screen, .overflow-y-auto, .overflow-x-auto {
                    height: auto !important;
                    overflow: visible !important;
                    display: block !important;
                }
                .no-print, aside, header, nav, .cbt-navbar, .cbt-customizer, [role="dialog"] {
                    display: none !important;
                }
                main {
                    padding: 0 !important;
                    margin: 0 !important;
                    max-width: 100% !important;
                }
                main > div.rounded-2xl {
                    border: none !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    background: #fff !important;
                }
                table {
                    width: 100% !important;
                    border-collapse: collapse !important;
                    font-size: 8.5pt !important;
                }
                th, td {
                    border: 1px solid #333 !important;
                    color: #000 !important;
                    background: transparent !important;
                }
            }
        </style>
    @endpush

    <div class="print-only mb-4">
        @include('print._kop-surat')
    </div>
@endif
