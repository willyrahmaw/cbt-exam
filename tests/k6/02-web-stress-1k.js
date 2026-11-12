import http from 'k6/http';
import { check, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8010';

// Custom Metrics
const errorRate = new Rate('custom_error_rate');
const loginLatency = new Trend('custom_login_latency');

export const options = {
    // Tahapan Ramping menuju 1.000 Virtual Users
    stages: [
        { duration: '30s', target: 200 },  // Tahap 1: Naik bertahap ke 200 VUs
        { duration: '45s', target: 500 },  // Tahap 2: Naik ke 500 VUs
        { duration: '1m',  target: 1000 }, // Tahap 3: Naik ke 1.000 VUs puncak
        { duration: '1m',  target: 1000 }, // Tahap 4: Bertahan di 1.000 VUs (Sustained Stress)
        { duration: '30s', target: 0 },    // Tahap 5: Turun kembali ke 0
    ],
    thresholds: {
        http_req_failed: ['rate<0.05'], // Toleransi error < 5% saat beban puncak 1k
        http_req_duration: ['p(95)<3000'], // 95% request di bawah 3 detik saat stress test
        custom_error_rate: ['rate<0.05'],
    },
};

export default function () {
    // 1. Request ke Health Endpoint (/up)
    const resHealth = http.get(`${BASE_URL}/up`, {
        tags: { endpoint: 'health' },
    });
    
    const healthOk = check(resHealth, {
        'health endpoint status 200': (r) => r.status === 200,
    });
    errorRate.add(!healthOk);

    // 2. Request ke Halaman Login (/login)
    const start = Date.now();
    const resLogin = http.get(`${BASE_URL}/login`, {
        tags: { endpoint: 'login_page' },
    });
    loginLatency.add(Date.now() - start);

    const loginOk = check(resLogin, {
        'login page status 200': (r) => r.status === 200,
    });
    errorRate.add(!loginOk);

    // Think time acak antara 1 s.d. 3 detik untuk merefleksikan jeda manusia
    sleep(1 + Math.random() * 2);
}

