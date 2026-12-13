import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

// Muat data peserta simulasi (disiapkan via: php artisan cbt:prepare-load-test --count=700)
const rawUsersData = JSON.parse(open('./data/users.json'));
const users = rawUsersData.users || [];
const examMeta = rawUsersData.meta || {};

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8010';

// Custom Metrics
const studentsLoggedIn = new Counter('students_logged_in');
const answersSaved = new Counter('answers_saved');
const examsCompleted = new Counter('exams_completed');
const loginLatency = new Trend('login_latency');
const startExamLatency = new Trend('start_exam_latency');
const answerSaveLatency = new Trend('answer_save_latency');
const finishExamLatency = new Trend('finish_exam_latency');
const simulationErrors = new Rate('simulation_errors');

export const options = {
    // Simulasi 700 Siswa Aktif Bersamaan (Ramp-up -> Sustained 700 VUs -> Submit)
    stages: [
        { duration: '20s', target: 200 },
        { duration: '25s', target: 450 },
        { duration: '30s', target: 700 }, // Puncak 700 siswa serentak
        { duration: '90s', target: 700 }, // Pengerjaan & autosave stabil 700 siswa
        { duration: '25s', target: 150 },
        { duration: '10s', target: 0 },
    ],
    thresholds: {
        http_req_failed: ['rate<0.05'],
        simulation_errors: ['rate<0.05'],
        answer_save_latency: ['p(95)<2500'],
    },
};

let vuSession = null;

export default function () {
    const userIndex = (__VU - 1) % users.length;
    const student = users[userIndex];

    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    };

    if (vuSession && vuSession.completed) {
        sleep(5);
        return;
    }

    // -------------------------------------------------------------------------
    // LANGKAH 1 & 2: Login Siswa (1x per VU) & Start Exam (1x per VU)
    // -------------------------------------------------------------------------
    if (!vuSession) {
        const loginStart = Date.now();
        const resLogin = http.post(
            `${BASE_URL}/api/load-test/login`,
            JSON.stringify({
                login: student.email,
                password: student.password,
            }),
            { headers }
        );
        loginLatency.add(Date.now() - loginStart);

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

        sleep(1 + Math.random() * 1.5);

        const startTs = Date.now();
        const resStart = http.post(
            `${BASE_URL}/api/load-test/start-exam`,
            JSON.stringify({
                user_id: userId,
                ujian_id: examMeta.ujian_id,
                token: examMeta.ujian_token || 'SIM1K',
            }),
            { headers }
        );
        startExamLatency.add(Date.now() - startTs);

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
    // LANGKAH 3: Pengerjaan 1 Butir Soal per Iterasi + Autosave
    // -------------------------------------------------------------------------
    if (vuSession.qIndex < vuSession.soals.length) {
        const soal = vuSession.soals[vuSession.qIndex];
        vuSession.qIndex++;

        sleep(2 + Math.random() * 2);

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
    sleep(1 + Math.random() * 1.5);

    const finishStart = Date.now();
    const resFinish = http.post(
        `${BASE_URL}/api/load-test/finish-exam`,
        JSON.stringify({ attempt_id: vuSession.attemptId }),
        { headers }
    );
    finishExamLatency.add(Date.now() - finishStart);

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
