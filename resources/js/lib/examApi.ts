export interface ClientAnswerState {
    soal_id: number;
    selected_opsi_ids: number[];
    jawaban_teks: string;
    selected_pairs: Record<string, string>;
    multi_match_selections: Record<string, string[]>;
    matrix_selections: Record<string, string>;
    is_ragu: boolean;
}

export interface ViolationResponse {
    locked: boolean;
    session_violation_count?: number;
    total_violation_count?: number;
    max_violations?: number;
    sisa?: number;
    redirect_url?: string | null;
    message?: string;
}

function getCsrfToken(): string {
    const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return meta?.content ?? '';
}

export async function postJson<T>(
    url: string,
    body: unknown,
    method: 'POST' | 'PUT' = 'POST',
): Promise<{ status: number; data: T }> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });

    const data = (await response.json().catch(() => ({}))) as T;
    return { status: response.status, data };
}

export function offlineQueueKey(attemptId: number): string {
    return `cbt_inertia_offline_queue_${attemptId}`;
}

export function readOfflineQueue(attemptId: number): Record<number, ClientAnswerState> {
    try {
        const raw = localStorage.getItem(offlineQueueKey(attemptId));
        return raw ? (JSON.parse(raw) as Record<number, ClientAnswerState>) : {};
    } catch {
        return {};
    }
}

export function writeOfflineQueue(attemptId: number, queue: Record<number, ClientAnswerState>): void {
    try {
        if (Object.keys(queue).length === 0) {
            localStorage.removeItem(offlineQueueKey(attemptId));
        } else {
            localStorage.setItem(offlineQueueKey(attemptId), JSON.stringify(queue));
        }
    } catch {
        // Ignore storage quota errors
    }
}
