import katex from 'katex';
import renderMathInElement from 'katex/dist/contrib/auto-render.mjs';
import 'katex/dist/contrib/mhchem.mjs';

window.katex = katex;
window.renderMathInElement = renderMathInElement;

export const katexDelimiters = [
    { left: '$$', right: '$$', display: true },
    { left: '$', right: '$', display: false },
    { left: '\\(', right: '\\)', display: false },
    { left: '\\[', right: '\\]', display: true },
];

export function renderKatex(target = document.body) {
    if (!target) return;
    try {
        renderMathInElement(target, {
            delimiters: katexDelimiters,
            throwOnError: false,
            errorColor: '#dc2626',
            ignoredTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code', 'option'],
            ignoredClasses: ['katex', 'katex-html', 'katex-display'],
        });
    } catch (e) {
        console.error('KaTeX rendering error:', e);
    }
}

window.renderKatex = renderKatex;

// Auto render saat DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    renderKatex();
});

// Auto render saat navigasi Livewire SPA
document.addEventListener('livewire:navigated', () => {
    renderKatex();
});

// Daftarkan hook ke Livewire saat Livewire diinisialisasi
function setupLivewireKaTeX() {
    if (window.Livewire && window.Livewire.hook) {
        window.Livewire.hook('morph.updated', ({ el }) => {
            requestAnimationFrame(() => {
                renderKatex(el || document.body);
            });
        });

        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                requestAnimationFrame(() => {
                    renderKatex();
                });
            });
        });
    }
}

document.addEventListener('livewire:init', setupLivewireKaTeX);

if (window.Livewire && window.Livewire.hook) {
    setupLivewireKaTeX();
}

// Alpine directive x-math
document.addEventListener('alpine:init', () => {
    if (window.Alpine) {
        window.Alpine.directive('math', (el) => {
            renderKatex(el);
        });
    }
});

