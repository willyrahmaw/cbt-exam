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

// State per-VU agar setiap siswa hanya login 1x dan mengerjakan ujian secara realistis (tanpa flood bcrypt berulang)
let vuSession = null;

export default function () {
    const userIndex = (__VU - 1) % users.length;
    const student = users[userIndex];

    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    };

    if (vuSession && vuSession.completed) {
        // Siswa sudah mengumpulkan ujian; jeda sebelum worker ramp-down
        sleep(5);
        return;
    }

    // -------------------------------------------------------------------------
    // LANGKAH 1 & 2: Login Siswa (1x per VU) & Start Exam (1x per VU)
    // -------------------------------------------------------------------------
    if (!vuSession) {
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
        const userId = resLogin.json().user.id;

        // Think time: Siswa membaca petunjuk di layar (1 - 3 detik)
        sleep(1 + Math.random() * 2);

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
            examsCompleted.add(1);
            vuSession = { userId, completed: true };
            sleep(3);
            return;
        }

        vuSession = {
            userId,
            attemptId: startData.attempt_id,
            soals: startData.soals || [],
            qIndex: 0,
            completed: false,
        };
    }

    // -------------------------------------------------------------------------
    // LANGKAH 3: Pengerjaan 1 Butir Soal per Iterasi (realistis + hemat CPU)
    // -------------------------------------------------------------------------
    if (vuSession.qIndex < vuSession.soals.length) {
        const soal = vuSession.soals[vuSession.qIndex];
        vuSession.qIndex++;

        // Simulasi waktu berpikir membaca soal (think time: 2 s.d. 5 detik)
        sleep(2 + Math.random() * 3);

        const answerPayload = {
            attempt_id: vuSession.attemptId,
            soal_id: soal.id,
            is_ragu: Math.random() < 0.1,
        };

        if (soal.tipe === 'pilihan_ganda' || soal.tipe === 'benar_salah') {
            if (soal.opsis && soal.opsis.length > 0) {
                const randomOpsi = soal.opsis[Math.floor(Math.random() * soal.opsis.length)];
                answerPayload.selected_opsi_ids = [randomOpsi.id];
            }
        } else if (soal.tipe === 'pilihan_ganda_kompleks') {
            if (soal.opsis && soal.opsis.length > 0) {
                answerPayload.selected_opsi_ids = soal.opsis.slice(0, 2).map((o) => o.id);
            }
        } else if (soal.tipe === 'isian_singkat') {
            answerPayload.jawaban_teks = 'k6';
        }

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
        return;
    }

    // -------------------------------------------------------------------------
    // LANGKAH 4: Submit & Selesaikan Ujian setelah semua soal terjawab
    // -------------------------------------------------------------------------
    sleep(1 + Math.random() * 2);

    const resFinish = http.post(
        `${BASE_URL}/api/load-test/finish-exam`,
        JSON.stringify({ attempt_id: vuSession.attemptId }),
        { headers }
    );
    const finishOk = check(resFinish, {
        'finish exam status 200': (r) => r.status === 200,
        'final score returned': (r) => {
            const body = r.json();
            return body && body.status === 'success';
        },
    });

    if (finishOk) {
        examsCompleted.add(1);
        vuSession.completed = true;
    } else {
        simulationErrors.add(1);
    }

    sleep(2);
}

