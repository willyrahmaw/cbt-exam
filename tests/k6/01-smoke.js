import http from 'k6/http';
import { check, sleep } from 'k6';

// Konfigurasi target URL (default http://127.0.0.1:8000 atau bisa di-override via -e BASE_URL=http://127.0.0.1:8007)
const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8010';

export const options = {
    vus: 5,
    duration: '10s',
    thresholds: {
        http_req_failed: ['rate<0.01'], // kegagalan < 1%
        http_req_duration: ['p(95)<500'], // 95% request selesai di bawah 500ms
    },
};

export default function () {
    // 1. Health check bawaan Laravel 11/12/13
    const resHealth = http.get(`${BASE_URL}/up`);
    check(resHealth, {
        'status /up is 200': (r) => r.status === 200,
    });

    // 2. Halaman Login Portal CBT
    const resLogin = http.get(`${BASE_URL}/login`);
    check(resLogin, {
        'status /login is 200': (r) => r.status === 200,
        'login page contains CBT': (r) => r.body && (r.body.includes('CBT') || r.body.includes('Masuk') || r.body.includes('login')),
    });

    sleep(1);
}
