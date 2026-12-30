import http from 'k6/http';
import exec from 'k6/execution';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

/**
 * Load Test Pemilos E-Voting — 665 Siswa Serentak (Target Server: 4 CPU Core / 4 GB RAM)
 *
 * Prasyarat:
 *   1. php tests/k6/prepare-pemilos-665.php
 *   2. k6 run -e BASE_URL=https://cbtdemo.willyrw.my.id tests/k6/07-pemilos-simulation-665.js
 *   3. php tests/k6/prepare-pemilos-665.php --cleanup
 */

const rawData = JSON.parse(open('./data/pemilos-665-voters.json'));
const EVENT_ID = rawData.event_id;
const KANDIDAT_IDS = rawData.kandidat_ids || [];
const VOTERS = rawData.voters || [];

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

// Custom Metrics
const votesSucceeded = new Counter('votes_succeeded');
const votesFailed = new Counter('votes_failed');
const evotingErrors = new Rate('evoting_errors');
const landingLatency = new Trend('evoting_landing_ms');
const loginLatency = new Trend('evoting_login_ms');
const bilikLatency = new Trend('evoting_bilik_ms');
const voteLatency = new Trend('evoting_vote_ms');
const liveLatency = new Trend('evoting_live_ms');

export const options = {
    scenarios: {
        // Skenario 1: 665 siswa unik login & mencoblos 1x dalam gelombang serentak (180 detik)
        voters_665: {
            executor: 'per-vu-iterations',
            vus: Math.min(VOTERS.length, 665),
            iterations: 1,
            maxDuration: '3m',
            exec: 'voterFlow',
            gracefulStop: '30s',
        },
        // Skenario 2: 2 layar proyektor polling hasil live count setiap 5 detik
        live_scoreboard: {
            executor: 'constant-vus',
            vus: 2,
            duration: '2m',
            exec: 'liveWatchFlow',
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        evoting_errors: ['rate<0.01'],
        http_req_duration: ['p(95)<1500', 'p(99)<3000'],
        evoting_vote_ms: ['p(95)<1800'],
        evoting_live_ms: ['p(95)<500'],
    },
};

function extractCsrfToken(html) {
    if (!html) return null;
    const inputMatch = html.match(/name="_token"\s+value="([^"]+)"/);
    if (inputMatch) return inputMatch[1];
    const metaMatch = html.match(/name="csrf-token"\s+content="([^"]+)"/);
    if (metaMatch) return metaMatch[1];
    return null;
}

export function voterFlow() {
    const idx = exec.scenario.iterationInTest;
    if (idx >= VOTERS.length) return;

    const voter = VOTERS[idx];
    const jar = http.cookieJar();

    // Sebar awal kedatangan siswa secara realistis (0-25 detik) agar tidak semua jatuh di milidetik ke-0
    sleep(Math.random() * 25);

    // 1. Buka halaman utama /evoting
    const landingRes = http.get(`${BASE_URL}/evoting?event=${EVENT_ID}`, { jar, tags: { step: 'landing' } });
    landingLatency.add(landingRes.timings.duration);

    const loginCsrf = extractCsrfToken(landingRes.body);
    const landingOk = check(landingRes, {
        'landing 200': (r) => r.status === 200,
        'landing csrf ada': () => !!loginCsrf,
    });
    if (!landingOk) {
        evotingErrors.add(true);
        votesFailed.add(1);
        return;
    }

    sleep(0.5 + Math.random() * 1.5);

    // 2. Login dengan NIS + Token (tanpa auto-follow dulu supaya bisa ukur waktu login)
    const loginRes = http.post(
        `${BASE_URL}/evoting/login-token`,
        {
            _token: loginCsrf,
            event_id: String(EVENT_ID),
            nis: voter.nis,
            token: voter.token,
        },
        { jar, redirects: 0, tags: { step: 'login' } }
    );
    loginLatency.add(loginRes.timings.duration);

    const loginOk = check(loginRes, {
        'login redirect ke bilik': (r) => r.status === 302 && String(r.headers['Location'] || '').includes('/evoting/bilik'),
    });
    if (!loginOk) {
        evotingErrors.add(true);
        votesFailed.add(1);
        return;
    }

    // 3. Buka halaman /evoting/bilik
    const bilikRes = http.get(`${BASE_URL}/evoting/bilik`, { jar, tags: { step: 'bilik' } });
    bilikLatency.add(bilikRes.timings.duration);

    const voteCsrf = extractCsrfToken(bilikRes.body);
    const bilikOk = check(bilikRes, {
        'bilik 200': (r) => r.status === 200,
        'bilik csrf ada': () => !!voteCsrf,
    });
    if (!bilikOk) {
        evotingErrors.add(true);
        votesFailed.add(1);
        return;
    }

    // Think time siswa membaca visi-misi paslon (2-6 detik)
    sleep(2 + Math.random() * 4);

    // 4. Kirim suara (1 siswa = 1 suara, atomik di DB)
    const chosenKandidat = KANDIDAT_IDS[Math.floor(Math.random() * KANDIDAT_IDS.length)];
    const voteRes = http.post(
        `${BASE_URL}/evoting/vote`,
        {
            _token: voteCsrf,
            kandidat_id: String(chosenKandidat),
        },
        { jar, redirects: 0, tags: { step: 'vote' } }
    );
    voteLatency.add(voteRes.timings.duration);

    const voteOk = check(voteRes, {
        'vote redirect ke selesai': (r) => r.status === 302 && String(r.headers['Location'] || '').includes('/evoting/selesai'),
    });
    if (!voteOk) {
        evotingErrors.add(true);
        votesFailed.add(1);
        return;
    }

    // 5. Buka halaman konfirmasi selesai
    const doneRes = http.get(`${BASE_URL}/evoting/selesai`, { jar, tags: { step: 'selesai' } });
    const doneOk = check(doneRes, {
        'selesai 200': (r) => r.status === 200,
    });

    evotingErrors.add(!doneOk);
    if (doneOk) {
        votesSucceeded.add(1);
    } else {
        votesFailed.add(1);
    }
}

export function liveWatchFlow() {
    const res = http.get(`${BASE_URL}/evoting/live/data?event=${EVENT_ID}`, {
        tags: { step: 'live_data' },
    });
    liveLatency.add(res.timings.duration);
    check(res, {
        'live data 200': (r) => r.status === 200,
    });
    sleep(5);
}

export function handleSummary(data) {
    return {
        'tests/k6/data/summary-pemilos-665.json': JSON.stringify(data, null, 2),
        stdout: textSummary(data),
    };
}

function textSummary(data) {
    const ok = data.metrics.votes_succeeded?.values?.count || 0;
    const fail = data.metrics.votes_failed?.values?.count || 0;
    const p95 = (data.metrics.http_req_duration?.values?.['p(95)'] || 0).toFixed(1);
    const p99 = (data.metrics.http_req_duration?.values?.['p(99)'] || 0).toFixed(1);
    const voteP95 = (data.metrics.evoting_vote_ms?.values?.['p(95)'] || 0).toFixed(1);
    const errRate = ((data.metrics.http_req_failed?.values?.rate || 0) * 100).toFixed(2);

    return [
        '',
        '====================================================',
        '  HASIL LOAD TEST PEMILOS E-VOTING (665 SISWA)',
        '====================================================',
        `  Target URL     : ${BASE_URL}`,
        `  Event ID       : ${EVENT_ID}`,
        `  Suara Sukses   : ${ok} / ${VOTERS.length}`,
        `  Suara Gagal    : ${fail}`,
        `  Error Rate     : ${errRate}%`,
        `  Latency p(95)  : ${p95} ms`,
        `  Latency p(99)  : ${p99} ms`,
        `  Vote p(95)     : ${voteP95} ms`,
        '====================================================',
        '',
    ].join('\n');
}
