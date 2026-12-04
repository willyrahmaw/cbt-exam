import 'katex/dist/katex.min.css';
import './sweetalert';
import './katex-init';
import './anti-cheat';
import './searchable-select';
import './dark-mode';
import './ui-customizer';

// Bypass Ngrok free interstitial warning page for Livewire & fetch requests
if (typeof window !== 'undefined' && window.location.hostname.includes('ngrok')) {
    if (window.fetch) {
        const originalFetch = window.fetch;
        window.fetch = function (resource, init = {}) {
            init.headers = init.headers || {};
            if (init.headers instanceof Headers) {
                init.headers.set('ngrok-skip-browser-warning', 'cbt');
            } else if (Array.isArray(init.headers)) {
                init.headers.push(['ngrok-skip-browser-warning', 'cbt']);
            } else {
                init.headers['ngrok-skip-browser-warning'] = 'cbt';
            }
            return originalFetch.call(this, resource, init);
        };
    }
}

console.log('CBT Application initialized.');
