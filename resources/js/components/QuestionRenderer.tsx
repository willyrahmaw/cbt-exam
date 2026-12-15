import { ArrowDown, ArrowUp, Check, RotateCcw } from 'lucide-react';
import { KatexText } from './KatexText';
import { MatchingQuestion } from './MatchingQuestion';
import type { ClientAnswerState } from '../lib/examApi';
import type { ExamQuestion } from '../types/exam';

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
        return (
            <MatchingQuestion
                mode="single"
                left={question.matching.left}
                right={question.matching.right}
                selectedPairs={answer.selected_pairs}
                fontSizeClass={fontSizeClass}
                onChange={(selected_pairs) => onUpdateAnswer({ selected_pairs }, true)}
                onZoomImage={onZoomImage}
            />
        );
    }

    if (tipe === 'penjodohan_banyak' && question.multi_matching) {
        return (
            <MatchingQuestion
                mode="multi"
                left={question.multi_matching.left}
                right={question.multi_matching.right}
                multiSelections={answer.multi_match_selections}
                fontSizeClass={fontSizeClass}
                onChange={(multi_match_selections) => onUpdateAnswer({ multi_match_selections }, true)}
                onZoomImage={onZoomImage}
            />
        );
    }

    return (
        <div className="p-4 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-200 text-sm flex items-center gap-2">
            <RotateCcw className="w-4 h-4 shrink-0" />
            <span>Tipe soal `{tipe}` belum memiliki renderer khusus.</span>
        </div>
    );
}
