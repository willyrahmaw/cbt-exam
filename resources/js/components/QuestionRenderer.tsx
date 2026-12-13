import { useState } from 'react';
import { ArrowDown, ArrowUp, Check, RotateCcw, X } from 'lucide-react';
import { KatexText } from './KatexText';
import type { ClientAnswerState } from '../lib/examApi';
import type { ExamQuestion } from '../types/exam';

const PAIR_COLORS = [
    'bg-teal-100 text-teal-800 border-teal-300 dark:bg-teal-950/70 dark:text-teal-300 dark:border-teal-700',
    'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-950/70 dark:text-blue-300 dark:border-blue-700',
    'bg-indigo-100 text-indigo-800 border-indigo-300 dark:bg-indigo-950/70 dark:text-indigo-300 dark:border-indigo-700',
    'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950/70 dark:text-amber-300 dark:border-amber-700',
    'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-950/70 dark:text-rose-300 dark:border-rose-700',
];

interface QuestionRendererProps {
    question: ExamQuestion;
    answer: ClientAnswerState;
    fontSizeClass: string;
    onUpdateAnswer: (patch: Partial<ClientAnswerState>, immediate?: boolean) => void;
    onZoomImage: (src: string, title: string) => void;
}

export function QuestionRenderer({
    question,
    answer,
    fontSizeClass,
    onUpdateAnswer,
    onZoomImage,
}: QuestionRendererProps) {
    const [activeMatchLeftId, setActiveMatchLeftId] = useState<number | null>(
        question.matching?.left[0]?.id ?? null,
    );
    const [activeMultiLeftId, setActiveMultiLeftId] = useState<number | null>(
        question.multi_matching?.left[0]?.id ?? null,
    );

    const tipe = question.tipe;

    if (tipe === 'benar_salah') {
        return (
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {question.opsis.map((op, idx) => {
                    const isSelected = answer.selected_opsi_ids.includes(op.id);
                    const labelText = op.teks?.trim() || op.label;
                    const isBenar =
                        labelText.toLowerCase().includes('benar') ||
                        op.label.toLowerCase().includes('benar') ||
                        idx === 0;
                    return (
                        <button
                            key={op.id}
                            type="button"
                            onClick={() => onUpdateAnswer({ selected_opsi_ids: [op.id] }, true)}
                            className={`flex items-center gap-3 p-4 rounded-xl border-2 text-left transition-all cursor-pointer ${
                                isSelected
                                    ? isBenar
                                        ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-100 shadow-sm'
                                        : 'border-rose-500 bg-rose-50 dark:bg-rose-950/40 text-rose-900 dark:text-rose-100 shadow-sm'
                                    : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/60 hover:border-neutral-300 dark:hover:border-neutral-600'
                            }`}
                        >
                            <span
                                className={`w-9 h-9 rounded-lg flex items-center justify-center font-bold text-sm shrink-0 ${
                                    isSelected
                                        ? isBenar
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-rose-600 text-white'
                                        : 'bg-neutral-100 dark:bg-neutral-700 text-neutral-600 dark:text-neutral-300'
                                }`}
                            >
                                {isBenar ? 'B' : 'S'}
                            </span>
                            <div className="flex-1 min-w-0">
                                <div className={`font-semibold ${fontSizeClass}`}>
                                    <KatexText text={labelText} />
                                </div>
                            </div>
                        </button>
                    );
                })}
            </div>
        );
    }

    if (tipe === 'pilihan_ganda') {
        return (
            <div className="space-y-2.5">
                {question.opsis.map((op) => {
                    const isSelected = answer.selected_opsi_ids.includes(op.id);
                    return (
                        <button
                            key={op.id}
                            type="button"
                            onClick={() => onUpdateAnswer({ selected_opsi_ids: [op.id] }, true)}
                            className={`w-full flex items-start gap-3.5 p-3.5 sm:p-4 rounded-xl border-2 text-left transition-all cursor-pointer ${
                                isSelected
                                    ? 'border-blue-600 bg-blue-50/80 dark:bg-blue-950/40 text-neutral-900 dark:text-white shadow-sm'
                                    : 'border-neutral-200 dark:border-neutral-700/80 bg-white dark:bg-neutral-800/50 hover:border-blue-300 dark:hover:border-blue-700'
                            }`}
                        >
                            <span
                                className={`w-8 h-8 rounded-lg flex items-center justify-center font-bold text-sm shrink-0 transition-colors ${
                                    isSelected
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-neutral-100 dark:bg-neutral-700 text-neutral-700 dark:text-neutral-200'
                                }`}
                            >
                                {op.label}
                            </span>
                            <div className="flex-1 min-w-0 space-y-2">
                                {op.teks && (
                                    <div className={`${fontSizeClass} leading-relaxed`}>
                                        <KatexText text={op.teks} />
                                    </div>
                                )}
                                {op.gambar && (
                                    <img
                                        src={op.gambar}
                                        alt={`Opsi ${op.label}`}
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            onZoomImage(op.gambar!, `Gambar Opsi ${op.label}`);
                                        }}
                                        className="max-h-44 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white p-1 cursor-zoom-in"
                                    />
                                )}
                            </div>
                        </button>
                    );
                })}
            </div>
        );
    }

    if (tipe === 'pilihan_ganda_kompleks') {
        const toggle = (opsiId: number) => {
            const exists = answer.selected_opsi_ids.includes(opsiId);
            const next = exists
                ? answer.selected_opsi_ids.filter((id) => id !== opsiId)
                : [...answer.selected_opsi_ids, opsiId];
            onUpdateAnswer({ selected_opsi_ids: next }, true);
        };

        return (
            <div className="space-y-2.5">
                <p className="text-xs font-medium text-blue-600 dark:text-blue-400">
                    Pilih satu atau lebih jawaban yang benar:
                </p>
                {question.opsis.map((op) => {
                    const isSelected = answer.selected_opsi_ids.includes(op.id);
                    return (
                        <button
                            key={op.id}
                            type="button"
                            onClick={() => toggle(op.id)}
                            className={`w-full flex items-start gap-3.5 p-3.5 sm:p-4 rounded-xl border-2 text-left transition-all cursor-pointer ${
                                isSelected
                                    ? 'border-blue-600 bg-blue-50/80 dark:bg-blue-950/40 text-neutral-900 dark:text-white shadow-sm'
                                    : 'border-neutral-200 dark:border-neutral-700/80 bg-white dark:bg-neutral-800/50 hover:border-blue-300 dark:hover:border-blue-700'
                            }`}
                        >
                            <span
                                className={`w-6 h-6 mt-0.5 rounded-md border-2 flex items-center justify-center shrink-0 transition-colors ${
                                    isSelected
                                        ? 'bg-blue-600 border-blue-600 text-white'
                                        : 'border-neutral-300 dark:border-neutral-600 bg-white dark:bg-neutral-800'
                                }`}
                            >
                                {isSelected && <Check className="w-4 h-4" />}
                            </span>
                            <div className="flex-1 min-w-0 space-y-2">
                                {op.teks && (
                                    <div className={`${fontSizeClass} leading-relaxed`}>
                                        <KatexText text={op.teks} />
                                    </div>
                                )}
                                {op.gambar && (
                                    <img
                                        src={op.gambar}
                                        alt={`Opsi ${op.label}`}
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            onZoomImage(op.gambar!, `Gambar Opsi ${op.label}`);
                                        }}
                                        className="max-h-44 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white p-1 cursor-zoom-in"
                                    />
                                )}
                            </div>
                        </button>
                    );
                })}
            </div>
        );
    }

    if (tipe === 'isian_singkat' || tipe === 'isian_angka') {
        return (
            <div className="space-y-2">
                <label className="block text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                    {tipe === 'isian_angka' ? 'Jawaban Angka' : 'Jawaban Singkat'}
                </label>
                <input
                    type={tipe === 'isian_angka' ? 'text' : 'text'}
                    inputMode={tipe === 'isian_angka' ? 'decimal' : 'text'}
                    dir="auto"
                    value={answer.jawaban_teks}
                    onChange={(e) => onUpdateAnswer({ jawaban_teks: e.target.value }, false)}
                    placeholder={
                        tipe === 'isian_angka'
                            ? 'Masukkan jawaban angka (contoh: 12 atau 3.5)...'
                            : 'Ketik jawaban singkat Anda di sini...'
                    }
                    className={`w-full px-4 py-3 rounded-xl border-2 border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white focus:border-blue-500 focus:outline-none ${fontSizeClass}`}
                />
            </div>
        );
    }

    if (tipe === 'essay') {
        return (
            <div className="space-y-2">
                <label className="block text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                    Jawaban Uraian / Essay
                </label>
                <textarea
                    rows={6}
                    dir="auto"
                    value={answer.jawaban_teks}
                    onChange={(e) => onUpdateAnswer({ jawaban_teks: e.target.value }, false)}
                    placeholder="Tuliskan jawaban lengkap Anda di sini..."
                    className={`w-full px-4 py-3 rounded-xl border-2 border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-neutral-900 dark:text-white focus:border-blue-500 focus:outline-none resize-y ${fontSizeClass}`}
                />
            </div>
        );
    }

    if (tipe === 'mengurutkan') {
        const orderedIds =
            answer.selected_opsi_ids.length > 0
                ? answer.selected_opsi_ids
                : question.opsis.map((o) => o.id);
        const byId = new Map(question.opsis.map((o) => [o.id, o]));
        const items = orderedIds
            .map((id) => byId.get(id))
            .filter((o): o is NonNullable<typeof o> => Boolean(o));

        const move = (idx: number, delta: number) => {
            const target = idx + delta;
            if (target < 0 || target >= items.length) return;
            const nextIds = items.map((i) => i.id);
            [nextIds[idx], nextIds[target]] = [nextIds[target], nextIds[idx]];
            onUpdateAnswer({ selected_opsi_ids: nextIds }, true);
        };

        return (
            <div className="space-y-2.5">
                <p className="text-xs font-medium text-blue-600 dark:text-blue-400">
                    Urutkan item berikut dari atas ke bawah menggunakan tombol panah:
                </p>
                {items.map((item, idx) => (
                    <div
                        key={item.id}
                        className="flex items-center gap-3 p-3.5 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/60"
                    >
                        <span className="w-7 h-7 rounded-lg bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 font-bold text-xs flex items-center justify-center shrink-0">
                            {idx + 1}
                        </span>
                        <div className={`flex-1 min-w-0 ${fontSizeClass}`}>
                            {item.teks && <KatexText text={item.teks} />}
                        </div>
                        <div className="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                disabled={idx === 0}
                                onClick={() => move(idx, -1)}
                                className="p-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-700 disabled:opacity-30 cursor-pointer"
                                title="Naikkan"
                            >
                                <ArrowUp className="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                disabled={idx === items.length - 1}
                                onClick={() => move(idx, 1)}
                                className="p-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-700 disabled:opacity-30 cursor-pointer"
                                title="Turunkan"
                            >
                                <ArrowDown className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        );
    }

    if (tipe === 'matrik_benar_salah' || tipe === 'pg_kategori' || tipe === 'klasifikasi') {
        const choices =
            tipe === 'matrik_benar_salah'
                ? ['Benar', 'Salah']
                : question.categories.length > 0
                  ? question.categories
                  : ['Kategori A', 'Kategori B'];

        const setRowChoice = (opsiId: number, val: string) => {
            const next = { ...answer.matrix_selections, [String(opsiId)]: val };
            onUpdateAnswer({ matrix_selections: next }, true);
        };

        return (
            <div className="space-y-3">
                <p className="text-xs font-medium text-blue-600 dark:text-blue-400">
                    Tentukan pilihan yang sesuai untuk setiap pernyataan:
                </p>
                <div className="divide-y divide-neutral-200 dark:divide-neutral-700 rounded-xl border border-neutral-200 dark:border-neutral-700 overflow-hidden">
                    {question.opsis.map((op, idx) => {
                        const selected = answer.matrix_selections[String(op.id)] ?? '';
                        return (
                            <div
                                key={op.id}
                                className="p-3.5 sm:p-4 bg-white dark:bg-neutral-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                            >
                                <div className={`flex-1 min-w-0 ${fontSizeClass}`}>
                                    <span className="font-bold text-neutral-400 mr-2">{idx + 1}.</span>
                                    {op.teks && <KatexText text={op.teks} />}
                                </div>
                                <div className="flex flex-wrap gap-1.5 shrink-0">
                                    {choices.map((choice) => {
                                        const active = selected === choice;
                                        return (
                                            <button
                                                key={choice}
                                                type="button"
                                                onClick={() => setRowChoice(op.id, choice)}
                                                className={`px-3 py-1.5 rounded-lg text-xs font-bold border transition-all cursor-pointer ${
                                                    active
                                                        ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                                        : 'bg-neutral-50 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-200 dark:border-neutral-700 hover:border-blue-400'
                                                }`}
                                            >
                                                {choice}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        );
    }

    if (tipe === 'penjodohan' && question.matching) {
        const { left, right } = question.matching;
        const rightByToken = new Map(right.map((r) => [r.token, r]));
        const leftColorMap = new Map(
            left.map((item, idx) => [item.id, PAIR_COLORS[idx % PAIR_COLORS.length]]),
        );

        const assignPair = (leftId: number, token: string) => {
            const next = { ...answer.selected_pairs };
            for (const [k, v] of Object.entries(next)) {
                if (v === token) delete next[k];
            }
            if (token) {
                next[String(leftId)] = token;
            } else {
                delete next[String(leftId)];
            }
            onUpdateAnswer({ selected_pairs: next }, true);

            const nextUnpaired = left.find((l) => l.id !== leftId && !next[String(l.id)]);
            if (nextUnpaired) setActiveMatchLeftId(nextUnpaired.id);
        };

        return (
            <div className="space-y-4">
                <p className="text-xs font-medium text-blue-600 dark:text-blue-400">
                    Klik item di kolom kiri, lalu klik pasangannya di kolom kanan (atau pilih lewat dropdown):
                </p>
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div className="space-y-2">
                        <div className="text-xs font-bold uppercase tracking-wider text-neutral-500">
                            Pernyataan (Kiri)
                        </div>
                        {left.map((item) => {
                            const pairedToken = answer.selected_pairs[String(item.id)];
                            const pairedRight = pairedToken ? rightByToken.get(pairedToken) : undefined;
                            const isActive = activeMatchLeftId === item.id;
                            const colorCls = leftColorMap.get(item.id) ?? PAIR_COLORS[0];

                            return (
                                <div
                                    key={item.id}
                                    onClick={() => setActiveMatchLeftId(item.id)}
                                    className={`p-3 rounded-xl border-2 transition-all cursor-pointer space-y-2 ${
                                        isActive
                                            ? 'border-blue-600 bg-blue-50/70 dark:bg-blue-950/30'
                                            : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50'
                                    }`}
                                >
                                    <div className="flex items-start gap-2.5">
                                        <span className="w-6 h-6 rounded-md bg-neutral-100 dark:bg-neutral-700 font-bold text-xs flex items-center justify-center shrink-0">
                                            {item.label}
                                        </span>
                                        <div className={`flex-1 min-w-0 ${fontSizeClass}`}>
                                            <KatexText text={item.teks} />
                                        </div>
                                        {pairedRight && (
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    assignPair(item.id, '');
                                                }}
                                                className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-xs font-bold shrink-0 ${colorCls}`}
                                                title="Hapus pasangan"
                                            >
                                                {pairedRight.code}
                                                <X className="w-3 h-3" />
                                            </button>
                                        )}
                                    </div>
                                    <select
                                        value={pairedToken ?? ''}
                                        onClick={(e) => e.stopPropagation()}
                                        onChange={(e) => assignPair(item.id, e.target.value)}
                                        className="w-full text-xs px-2.5 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900"
                                    >
                                        <option value="">-- Pilih Pasangan --</option>
                                        {right.map((r) => (
                                            <option key={r.token} value={r.token}>
                                                {r.code}. {r.teks}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            );
                        })}
                    </div>

                    <div className="space-y-2">
                        <div className="text-xs font-bold uppercase tracking-wider text-neutral-500">
                            Pilihan Pasangan (Kanan)
                        </div>
                        {right.map((r) => {
                            const pairedLeftEntry = Object.entries(answer.selected_pairs).find(
                                ([, tok]) => tok === r.token,
                            );
                            const pairedLeftId = pairedLeftEntry ? Number(pairedLeftEntry[0]) : null;
                            const pairedLeft = pairedLeftId
                                ? left.find((l) => l.id === pairedLeftId)
                                : undefined;
                            const colorCls = pairedLeftId
                                ? leftColorMap.get(pairedLeftId) ?? PAIR_COLORS[0]
                                : '';

                            return (
                                <button
                                    key={r.token}
                                    type="button"
                                    onClick={() => {
                                        if (activeMatchLeftId) {
                                            assignPair(activeMatchLeftId, r.token);
                                        }
                                    }}
                                    className={`w-full flex items-start gap-2.5 p-3 rounded-xl border-2 text-left transition-all cursor-pointer ${
                                        pairedLeft
                                            ? colorCls
                                            : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50 hover:border-blue-400'
                                    }`}
                                >
                                    <span className="w-6 h-6 rounded-md bg-neutral-100 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200 font-bold text-xs flex items-center justify-center shrink-0">
                                        {r.code}
                                    </span>
                                    <div className={`flex-1 min-w-0 ${fontSizeClass}`}>
                                        <KatexText text={r.teks} />
                                    </div>
                                    {pairedLeft && (
                                        <span className="text-xs font-bold px-2 py-0.5 rounded bg-white/70 dark:bg-black/30 shrink-0">
                                            ← {pairedLeft.label}
                                        </span>
                                    )}
                                </button>
                            );
                        })}
                    </div>
                </div>
            </div>
        );
    }

    if (tipe === 'penjodohan_banyak' && question.multi_matching) {
        const { left, right } = question.multi_matching;
        const rightByToken = new Map(right.map((r) => [r.token, r]));

        const toggleMulti = (leftId: number, token: string) => {
            const current = answer.multi_match_selections[String(leftId)] ?? [];
            const exists = current.includes(token);
            const nextList = exists ? current.filter((t) => t !== token) : [...current, token];
            const next = { ...answer.multi_match_selections };
            if (nextList.length > 0) {
                next[String(leftId)] = nextList;
            } else {
                delete next[String(leftId)];
            }
            onUpdateAnswer({ multi_match_selections: next }, true);
        };

        return (
            <div className="space-y-4">
                <p className="text-xs font-medium text-blue-600 dark:text-blue-400">
                    Pilih item di kiri, lalu centang satu atau lebih pasangan di kanan:
                </p>
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div className="space-y-2">
                        {left.map((item) => {
                            const selectedTokens = answer.multi_match_selections[String(item.id)] ?? [];
                            const isActive = activeMultiLeftId === item.id;
                            return (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => setActiveMultiLeftId(item.id)}
                                    className={`w-full p-3 rounded-xl border-2 text-left transition-all cursor-pointer space-y-2 ${
                                        isActive
                                            ? 'border-blue-600 bg-blue-50/70 dark:bg-blue-950/30'
                                            : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50'
                                    }`}
                                >
                                    <div className="flex items-start gap-2.5">
                                        <span className="w-6 h-6 rounded-md bg-neutral-100 dark:bg-neutral-700 font-bold text-xs flex items-center justify-center shrink-0">
                                            {item.label}
                                        </span>
                                        <div className={`flex-1 min-w-0 ${fontSizeClass}`}>
                                            <KatexText text={item.teks} />
                                        </div>
                                    </div>
                                    {selectedTokens.length > 0 && (
                                        <div className="flex flex-wrap gap-1">
                                            {selectedTokens.map((tok) => {
                                                const r = rightByToken.get(tok);
                                                return (
                                                    <span
                                                        key={tok}
                                                        className="px-2 py-0.5 rounded bg-blue-600 text-white text-xs font-bold"
                                                    >
                                                        {r?.code ?? tok}
                                                    </span>
                                                );
                                            })}
                                        </div>
                                    )}
                                </button>
                            );
                        })}
                    </div>

                    <div className="space-y-2">
                        {right.map((r) => {
                            const activeList = activeMultiLeftId
                                ? answer.multi_match_selections[String(activeMultiLeftId)] ?? []
                                : [];
                            const isChecked = activeList.includes(r.token);
                            return (
                                <button
                                    key={r.token}
                                    type="button"
                                    onClick={() => {
                                        if (activeMultiLeftId) toggleMulti(activeMultiLeftId, r.token);
                                    }}
                                    className={`w-full flex items-start gap-2.5 p-3 rounded-xl border-2 text-left transition-all cursor-pointer ${
                                        isChecked
                                            ? 'border-blue-600 bg-blue-50/80 dark:bg-blue-950/40'
                                            : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50 hover:border-blue-400'
                                    }`}
                                >
                                    <span
                                        className={`w-6 h-6 rounded-md border flex items-center justify-center text-xs font-bold shrink-0 ${
                                            isChecked
                                                ? 'bg-blue-600 border-blue-600 text-white'
                                                : 'bg-neutral-100 dark:bg-neutral-700 border-neutral-300 dark:border-neutral-600'
                                        }`}
                                    >
                                        {isChecked ? <Check className="w-3.5 h-3.5" /> : r.code}
                                    </span>
                                    <div className={`flex-1 min-w-0 ${fontSizeClass}`}>
                                        <KatexText text={r.teks} />
                                    </div>
                                </button>
                            );
                        })}
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="p-4 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-200 text-sm flex items-center gap-2">
            <RotateCcw className="w-4 h-4 shrink-0" />
            <span>Tipe soal `{tipe}` belum memiliki renderer khusus.</span>
        </div>
    );
}
