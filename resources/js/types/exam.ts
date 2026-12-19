export interface ExamOpsi {
    id: number;
    label: string;
    teks: string | null;
    gambar: string | null;
}

export interface ExamWacana {
    id: number;
    judul: string;
    konten: string;
    gambar: string | null;
}

export interface MatchingLeftItem {
    id: number;
    label: string;
    teks: string;
    gambar: string | null;
}

export interface MatchingRightItem {
    token: string;
    code: string;
    teks: string;
    gambar?: string | null;
}

export interface ExamQuestion {
    index: number;
    no: number;
    soal_id: number;
    tipe: string;
    pertanyaan: string;
    gambar: string | null;
    poin: number;
    categories: string[];
    wacana: ExamWacana | null;
    opsis: ExamOpsi[];
    matching: {
        left: MatchingLeftItem[];
        right: MatchingRightItem[];
    } | null;
    multi_matching: {
        left: MatchingLeftItem[];
        right: MatchingRightItem[];
    } | null;
}

export interface ExamAnnouncement {
    id: number;
    pesan: string;
    tipe: string;
}

export interface ExamPageProps {
    attempt: {
        id: number;
        ujian_id: number;
        remaining_seconds: number;
        min_submit_wait_seconds: number;
        violation_count: number;
        session_violation_count: number;
        max_violation_count: number;
    };
    ujian: {
        id: number;
        judul: string;
        mapel_nama: string;
        is_anti_cheat: boolean;
        durasi_menit: number;
        min_submit_minutes: number;
    };
    student: {
        name: string;
        nomor_induk: string;
        nomor_peserta: string;
    };
    school?: {
        name: string;
        logo_url: string | null;
    };
    questions: ExamQuestion[];
    initialAnswers: Record<number, import('../lib/examApi').ClientAnswerState>;
    pengumuman: ExamAnnouncement | null;
    endpoints: {
        saveAnswer: string;
        syncOffline: string;
        violation: string;
        activity: string;
        announcement: string;
        submit: string;
        exitUrl: string;
    };
}
