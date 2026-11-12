import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

// Muat data 1.000 user yang telah digenerate
const rawUsersData = JSON.parse(open('./data/users.json'));
const users = rawUsersData.users || [];
const examMeta = rawUsersData.meta || {};

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8010';

// Custom Metrics
const studentsLoggedIn = new Counter('students_logged_in');
const answersSaved = new Counter('answers_saved');
const examsCompleted = new Counter('exams_completed');
const answerSaveLatency = new Trend('answer_save_latency');
const simulationErrors = new Rate('simulation_errors');

export const options = {
    // Simulasi 1.000 Siswa Mengerjakan Ujian Massal
    stages: [
        { duration: '30s', target: 200 },  // 0 - 200 siswa masuk
        { duration: '45s', target: 500 },  // 200 - 500 siswa
        { duration: '1m',  target: 1000 }, // Puncak 1.000 siswa aktif bersamaan
        { duration: '2m',  target: 1000 }, // Pengerjaan intensif 1.000 siswa (autosave berlangsung)
        { duration: '45s', target: 200 },  // Siswa mulai submit ujian selesai
        { duration: '15s', target: 0 },    // Selesai
    ],
    thresholds: {
        http_req_failed: ['rate<0.05'],
        simulation_errors: ['rate<0.05'],
        answer_save_latency: ['p(95)<2500'], // 95% request autosave selesai < 2.5s
    },
};

export default function () {
    // Dapatkan akun siswa unik untuk Virtual User (VU) ini
    const userIndex = (__VU - 1) % users.length;
    const student = users[userIndex];

    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    };

    // -------------------------------------------------------------------------
    // LANGKAH 1: Login Siswa
    // -------------------------------------------------------------------------
    const loginPayload = JSON.stringify({
        login: student.email,
        password: student.password,
    });

    const resLogin = http.post(`${BASE_URL}/api/load-test/login`, loginPayload, { headers });
    const loginSuccess = check(resLogin, {
        'login status 200': (r) => r.status === 200,
        'user returned in login': (r) => {
            const body = r.json();
            return body && body.status === 'success' && body.user && body.user.id;
        },
    });

    if (!loginSuccess) {
        simulationErrors.add(1);
        sleep(2);
        return;
    }

    studentsLoggedIn.add(1);
    const userData = resLogin.json().user;
    const userId = userData.id;

    // Think time: Siswa membaca petunjuk di layar (1 - 3 detik)
    sleep(1 + Math.random() * 2);

    // -------------------------------------------------------------------------
    // LANGKAH 2: Masukkan Token & Mulai Ujian
    // -------------------------------------------------------------------------
    const startPayload = JSON.stringify({
        user_id: userId,
        ujian_id: examMeta.ujian_id,
        token: examMeta.ujian_token || 'SIM1K',
    });

    const resStart = http.post(`${BASE_URL}/api/load-test/start-exam`, startPayload, { headers });
    const startSuccess = check(resStart, {
        'start exam status 200': (r) => r.status === 200,
        'attempt id received': (r) => {
            const body = r.json();
            return body && (body.status === 'success' || body.status === 'completed');
        },
    });

    if (!startSuccess) {
        simulationErrors.add(1);
        sleep(2);
        return;
    }

    const startData = resStart.json();
    if (startData.status === 'completed') {
        // Attempt sudah pernah diselesaikan
        examsCompleted.add(1);
        sleep(1);
        return;
    }

    const attemptId = startData.attempt_id;
    const soals = startData.soals || [];

    // -------------------------------------------------------------------------
    // LANGKAH 3: Pengerjaan Soal & Autosave Berkala
    // -------------------------------------------------------------------------
    for (let i = 0; i < soals.length; i++) {
        const soal = soals[i];

        // Simulasi waktu berpikir membaca soal (think time: 2 s.d. 5 detik)
        sleep(2 + Math.random() * 3);

        let answerPayload = {
            attempt_id: attemptId,
            soal_id: soal.id,
            is_ragu: Math.random() < 0.1, // 10% kemungkinan ragu-ragu
        };

        if (soal.tipe === 'pilihan_ganda' || soal.tipe === 'benar_salah') {
            if (soal.opsis && soal.opsis.length > 0) {
                // Pilih salah satu opsi acak
                const randomOpsi = soal.opsis[Math.floor(Math.random() * soal.opsis.length)];
                answerPayload.selected_opsi_ids = [randomOpsi.id];
            }
        } else if (soal.tipe === 'pilihan_ganda_kompleks') {
            if (soal.opsis && soal.opsis.length > 0) {
                // Pilih 1 atau 2 opsi acak
                const picked = soal.opsis.slice(0, 2).map((o) => o.id);
                answerPayload.selected_opsi_ids = picked;
            }
        } else if (soal.tipe === 'isian_singkat') {
            answerPayload.jawaban_teks = 'k6';
        }

        // Kirim autosave ke server
        const saveStart = Date.now();
        const resSave = http.post(`${BASE_URL}/api/load-test/save-answer`, JSON.stringify(answerPayload), { headers });
        answerSaveLatency.add(Date.now() - saveStart);

        const saveOk = check(resSave, {
            'autosave status 200': (r) => r.status === 200,
        });

        if (saveOk) {
            answersSaved.add(1);
        } else {
            simulationErrors.add(1);
        }
    }

    // -------------------------------------------------------------------------
    // LANGKAH 4: Submit & Selesaikan Ujian
    // -------------------------------------------------------------------------
    sleep(1 + Math.random() * 2);

    const finishPayload = JSON.stringify({
        attempt_id: attemptId,
    });

    const resFinish = http.post(`${BASE_URL}/api/load-test/finish-exam`, finishPayload, { headers });
    const finishOk = check(resFinish, {
        'finish exam status 200': (r) => r.status === 200,
        'final score returned': (r) => {
            const body = r.json();
            return body && body.status === 'success';
        },
    });

    if (finishOk) {
        examsCompleted.add(1);
    } else {
        simulationErrors.add(1);
    }

    sleep(1);
}

