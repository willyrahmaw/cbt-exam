@push('styles')
    <style>
        .print-only {
            display: none;
        }
        @media print {
            @page {
                size: 330mm 215mm;
                margin: 10mm;
            }
            .print-only {
                display: block !important;
            }
            .print-only-grid {
                display: grid !important;
            }
            html, body,
            .h-full, .h-screen, .h-dvh, .min-h-screen, .min-h-0,
            .overflow-hidden, .overflow-x-hidden, .overflow-y-auto, .overflow-x-auto, .overflow-auto {
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                overflow: visible !important;
                display: block !important;
            }
            html, body {
                width: 100% !important;
                background: #fff !important;
                color: #000 !important;
                font-size: 9pt !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            .no-print, aside, header, nav, footer, .cbt-navbar, .cbt-customizer, [role="dialog"] {
                display: none !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            main > div.rounded-2xl,
            .rounded-2xl {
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
            thead {
                display: table-header-group;
            }
            tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }
            th, td {
                border: 1px solid #333 !important;
                color: #000 !important;
                background: transparent !important;
                padding: 4px 5px !important;
            }
            th {
                background: #f3f4f6 !important;
                font-weight: 700 !important;
            }
        }
    </style>
@endpush

@if (($layout ?? 'layouts.portal') !== 'layouts.portal')
    <div class="print-only mb-4">
        @include('print._kop-surat')
    </div>
@endif
