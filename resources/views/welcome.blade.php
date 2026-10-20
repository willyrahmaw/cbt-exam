<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-neutral-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>CBT System - Fondasi Siap</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full flex flex-col justify-center items-center p-6 text-neutral-800">
        <div class="max-w-xl w-full bg-white border border-neutral-200 rounded-lg p-8 shadow-sm">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-4 h-8 bg-primary rounded-sm"></div>
                <div>
                    <h1 class="text-2xl font-bold text-neutral-900">Aplikasi CBT v2</h1>
                    <p class="text-sm text-neutral-500">Status: Fondasi & Asset Pipeline Aktif</p>
                </div>
            </div>

            <!-- Palet Warna Solid Test -->
            <div class="mb-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-2">Uji Token Warna Solid</h2>
                <div class="grid grid-cols-6 gap-2 text-center text-xs text-white font-medium">
                    <div class="bg-primary py-2 rounded">Primary</div>
                    <div class="bg-accent py-2 rounded">Accent</div>
                    <div class="bg-neutral-700 py-2 rounded">Neutral</div>
                    <div class="bg-success py-2 rounded">Success</div>
                    <div class="bg-danger py-2 rounded">Danger</div>
                    <div class="bg-warning py-2 rounded">Warning</div>
                </div>
            </div>

            <!-- Formula KaTeX + mhchem Test -->
            <div class="mb-6 bg-neutral-50 p-4 rounded border border-neutral-200">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-2">Uji Rumus KaTeX & mhchem</h2>
                <div class="space-y-2 text-sm">
                    <p><strong>Matematika:</strong> $f(x) = \int_{0}^{\infty} \frac{x^3}{e^x - 1} \, dx = \frac{\pi^4}{15}$</p>
                    <p><strong>Kimia (mhchem):</strong> $\ce{2H2 + O2 -> 2H2O}$ dan $\ce{CaCO3 + 2HCl -> CaCl2 + CO2 ^ + H2O}$</p>
                </div>
            </div>

            <!-- SweetAlert2 Test Button -->
            <div class="flex items-center justify-between pt-4 border-t border-neutral-200">
                <span class="text-xs text-neutral-500">Laravel 13 + Livewire + Vite</span>
                <button
                    type="button"
                    onclick="window.notify.success('Berhasil!', 'Fondasi CBT, SweetAlert2, dan KaTeX aktif.')"
                    class="px-4 py-2 bg-primary hover:bg-primary-700 text-white rounded text-sm font-medium transition cursor-pointer"
                >
                    Uji SweetAlert2
                </button>
            </div>
        </div>
    </body>
</html>
