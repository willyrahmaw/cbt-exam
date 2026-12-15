import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Link2, RotateCcw, Unlink, X } from 'lucide-react';
import { KatexText } from './KatexText';
import type { MatchingLeftItem, MatchingRightItem } from '../types/exam';

interface PairPalette {
    card: string;
    badge: string;
    chip: string;
    stroke: string;
    dot: string;
}

const PALETTES: PairPalette[] = [
    {
        card: 'border-teal-500 bg-teal-50/70 dark:bg-teal-950/35 dark:border-teal-500/80',
        badge: 'bg-teal-600 text-white',
        chip: 'bg-teal-100 text-teal-800 border-teal-300 dark:bg-teal-900/70 dark:text-teal-200 dark:border-teal-700',
        stroke: '#0d9488',
        dot: 'bg-teal-500 border-white dark:border-neutral-900',
    },
    {
        card: 'border-blue-500 bg-blue-50/70 dark:bg-blue-950/35 dark:border-blue-500/80',
        badge: 'bg-blue-600 text-white',
        chip: 'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-900/70 dark:text-blue-200 dark:border-blue-700',
        stroke: '#2563eb',
        dot: 'bg-blue-500 border-white dark:border-neutral-900',
    },
    {
        card: 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/35 dark:border-indigo-500/80',
        badge: 'bg-indigo-600 text-white',
        chip: 'bg-indigo-100 text-indigo-800 border-indigo-300 dark:bg-indigo-900/70 dark:text-indigo-200 dark:border-indigo-700',
        stroke: '#4f46e5',
        dot: 'bg-indigo-500 border-white dark:border-neutral-900',
    },
    {
        card: 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/35 dark:border-amber-500/80',
        badge: 'bg-amber-600 text-white',
        chip: 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/70 dark:text-amber-200 dark:border-amber-700',
        stroke: '#d97706',
        dot: 'bg-amber-500 border-white dark:border-neutral-900',
    },
    {
        card: 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/35 dark:border-rose-500/80',
        badge: 'bg-rose-600 text-white',
        chip: 'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-900/70 dark:text-rose-200 dark:border-rose-700',
        stroke: '#e11d48',
        dot: 'bg-rose-500 border-white dark:border-neutral-900',
    },
    {
        card: 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/35 dark:border-emerald-500/80',
        badge: 'bg-emerald-600 text-white',
        chip: 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-900/70 dark:text-emerald-200 dark:border-emerald-700',
        stroke: '#059669',
        dot: 'bg-emerald-500 border-white dark:border-neutral-900',
    },
];

interface ConnectorLine {
    key: string;
    d: string;
    stroke: string;
    x1: number;
    y1: number;
    x2: number;
    y2: number;
}

interface SingleMatchingProps {
    mode: 'single';
    left: MatchingLeftItem[];
    right: MatchingRightItem[];
    selectedPairs: Record<string, string>;
    fontSizeClass: string;
    onChange: (next: Record<string, string>) => void;
    onZoomImage: (src: string, title: string) => void;
}

interface MultiMatchingProps {
    mode: 'multi';
    left: MatchingLeftItem[];
    right: MatchingRightItem[];
    multiSelections: Record<string, string[]>;
    fontSizeClass: string;
    onChange: (next: Record<string, string[]>) => void;
    onZoomImage: (src: string, title: string) => void;
}

type MatchingQuestionProps = SingleMatchingProps | MultiMatchingProps;

export function MatchingQuestion(props: MatchingQuestionProps) {
    const { left, right, fontSizeClass, onZoomImage } = props;
    const [activeLeftId, setActiveLeftId] = useState<number | null>(() => {
        if (props.mode === 'single') {
            return left.find((l) => !props.selectedPairs[String(l.id)])?.id ?? left[0]?.id ?? null;
        }
        return left[0]?.id ?? null;
    });

    const containerRef = useRef<HTMLDivElement | null>(null);
    const leftDotRefs = useRef<Record<number, HTMLSpanElement | null>>({});
    const rightDotRefs = useRef<Record<string, HTMLSpanElement | null>>({});
    const [lines, setLines] = useState<ConnectorLine[]>([]);

    const rightByToken = new Map(right.map((r) => [r.token, r]));
    const leftPaletteMap = new Map(left.map((item, idx) => [item.id, PALETTES[idx % PALETTES.length]]));

    const computeLines = useCallback(() => {
        const container = containerRef.current;
        if (!container || window.innerWidth < 1024) {
            setLines([]);
            return;
        }

        const cRect = container.getBoundingClientRect();
        const nextLines: ConnectorLine[] = [];

        const pushLine = (leftId: number, token: string, stroke: string) => {
            const lEl = leftDotRefs.current[leftId];
            const rEl = rightDotRefs.current[token];
            if (!lEl || !rEl) return;

            const lRect = lEl.getBoundingClientRect();
            const rRect = rEl.getBoundingClientRect();
            const x1 = lRect.left + lRect.width / 2 - cRect.left;
            const y1 = lRect.top + lRect.height / 2 - cRect.top;
            const x2 = rRect.left + rRect.width / 2 - cRect.left;
            const y2 = rRect.top + rRect.height / 2 - cRect.top;
            const dx = Math.max(40, (x2 - x1) * 0.5);

            nextLines.push({
                key: `${leftId}-${token}`,
                d: `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}`,
                stroke,
                x1,
                y1,
                x2,
                y2,
            });
        };

        if (props.mode === 'single') {
            for (const item of left) {
                const tok = props.selectedPairs[String(item.id)];
                if (tok) {
                    const pal = leftPaletteMap.get(item.id) ?? PALETTES[0];
                    pushLine(item.id, tok, pal.stroke);
                }
            }
        } else {
            for (const item of left) {
                const toks = props.multiSelections[String(item.id)] ?? [];
                const pal = leftPaletteMap.get(item.id) ?? PALETTES[0];
                for (const tok of toks) {
                    pushLine(item.id, tok, pal.stroke);
                }
            }
        }

        setLines(nextLines);
    }, [left, props]);

    useLayoutEffect(() => {
        computeLines();
    }, [computeLines, fontSizeClass]);

    useEffect(() => {
        const container = containerRef.current;
        if (!container) return;

        const ro = new ResizeObserver(() => computeLines());
        ro.observe(container);
        window.addEventListener('resize', computeLines);

        return () => {
            ro.disconnect();
            window.removeEventListener('resize', computeLines);
        };
    }, [computeLines]);

    const handleSinglePair = (leftId: number, token: string) => {
        if (props.mode !== 'single') return;
        const next = { ...props.selectedPairs };

        // Clicking an already-paired right item for the active left item toggles it off
        if (next[String(leftId)] === token) {
            delete next[String(leftId)];
            props.onChange(next);
            return;
        }

        for (const [k, v] of Object.entries(next)) {
            if (v === token) delete next[k];
        }
        if (token) {
            next[String(leftId)] = token;
        } else {
            delete next[String(leftId)];
        }
        props.onChange(next);

        const nextUnpaired = left.find((l) => l.id !== leftId && !next[String(l.id)]);
        if (nextUnpaired) {
            setActiveLeftId(nextUnpaired.id);
        }
    };

    const handleMultiToggle = (leftId: number, token: string) => {
        if (props.mode !== 'multi') return;
        const curr = props.multiSelections[String(leftId)] ?? [];
        const exists = curr.includes(token);
        const updated = exists ? curr.filter((t) => t !== token) : [...curr, token];
        const next = { ...props.multiSelections };
        if (updated.length > 0) {
            next[String(leftId)] = updated;
        } else {
            delete next[String(leftId)];
        }
        props.onChange(next);
    };

    const pairedCount =
        props.mode === 'single'
            ? Object.keys(props.selectedPairs).length
            : Object.keys(props.multiSelections).length;

    const resetAll = () => {
        if (props.mode === 'single') {
            props.onChange({});
        } else {
            props.onChange({});
        }
        setActiveLeftId(left[0]?.id ?? null);
    };

    return (
        <div className="space-y-4">
            {/* Instruction & Status Bar */}
            <div className="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/70">
                <div className="flex items-center gap-2 text-xs text-blue-800 dark:text-blue-200 font-medium">
                    <Link2 className="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" />
                    <span>
                        {props.mode === 'single'
                            ? 'Klik pernyataan di kiri, lalu klik pasangannya di kanan untuk menghubungkan.'
                            : 'Pilih pernyataan di kiri, lalu klik satu atau lebih pasangan di kanan.'}
                    </span>
                </div>
                <div className="flex items-center gap-2.5">
                    <span className="text-xs font-bold text-neutral-600 dark:text-neutral-300">
                        {pairedCount}/{left.length} terpasang
                    </span>
                    {pairedCount > 0 && (
                        <button
                            type="button"
                            onClick={resetAll}
                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-white dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-200 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 dark:hover:bg-rose-950/40 transition cursor-pointer"
                        >
                            <RotateCcw className="w-3 h-3" />
                            Reset
                        </button>
                    )}
                </div>
            </div>

            {/* Two-Column Matching Canvas with SVG Lines */}
            <div ref={containerRef} className="relative grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-14">
                {/* SVG Connector Layer (Desktop) */}
                {lines.length > 0 && (
                    <svg
                        className="hidden lg:block absolute inset-0 w-full h-full pointer-events-none z-10"
                        aria-hidden="true"
                    >
                        {lines.map((line) => (
                            <g key={line.key}>
                                <path
                                    d={line.d}
                                    fill="none"
                                    stroke={line.stroke}
                                    strokeWidth={2.5}
                                    strokeLinecap="round"
                                    opacity={0.85}
                                />
                                <circle cx={line.x1} cy={line.y1} r={4} fill={line.stroke} />
                                <circle cx={line.x2} cy={line.y2} r={4} fill={line.stroke} />
                            </g>
                        ))}
                    </svg>
                )}

                {/* Left Column */}
                <div className="space-y-2.5 relative z-20">
                    <div className="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 px-1">
                        Kolom Kiri &bull; Pernyataan
                    </div>
                    {left.map((item) => {
                        const pal = leftPaletteMap.get(item.id) ?? PALETTES[0];
                        const isActive = activeLeftId === item.id;

                        const singleToken = props.mode === 'single' ? props.selectedPairs[String(item.id)] : undefined;
                        const singleRight = singleToken ? rightByToken.get(singleToken) : undefined;
                        const multiTokens = props.mode === 'multi' ? props.multiSelections[String(item.id)] ?? [] : [];
                        const hasPair = props.mode === 'single' ? Boolean(singleRight) : multiTokens.length > 0;

                        return (
                            <div
                                key={item.id}
                                role="button"
                                tabIndex={0}
                                onClick={() => setActiveLeftId(item.id)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter' || e.key === ' ') {
                                        e.preventDefault();
                                        setActiveLeftId(item.id);
                                    }
                                }}
                                className={`relative p-3.5 rounded-xl border-2 transition-all cursor-pointer select-none space-y-2 ${
                                    isActive
                                        ? `${pal.card} ring-2 ring-blue-500/40 shadow-sm`
                                        : hasPair
                                          ? pal.card
                                          : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50 hover:border-neutral-300 dark:hover:border-neutral-600'
                                }`}
                            >
                                {/* Desktop Right Anchor Dot */}
                                <span
                                    ref={(el) => {
                                        leftDotRefs.current[item.id] = el;
                                    }}
                                    className={`hidden lg:block absolute -right-2 top-1/2 -translate-y-1/2 w-3.5 h-3.5 rounded-full border-2 transition-transform ${
                                        hasPair || isActive
                                            ? `${pal.dot} scale-110`
                                            : 'bg-neutral-300 dark:bg-neutral-600 border-white dark:border-neutral-900'
                                    }`}
                                />

                                <div className="flex items-start gap-2.5">
                                    <span
                                        className={`w-7 h-7 rounded-lg font-bold text-xs flex items-center justify-center shrink-0 ${
                                            isActive || hasPair
                                                ? pal.badge
                                                : 'bg-neutral-100 dark:bg-neutral-700 text-neutral-700 dark:text-neutral-200'
                                        }`}
                                    >
                                        {item.label}
                                    </span>
                                    <div className="flex-1 min-w-0 space-y-2">
                                        <div className={`${fontSizeClass} leading-snug`}>
                                            <KatexText text={item.teks} />
                                        </div>
                                        {item.gambar && (
                                            <img
                                                src={item.gambar}
                                                alt={`Item ${item.label}`}
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    onZoomImage(item.gambar!, `Gambar Pernyataan ${item.label}`);
                                                }}
                                                className="max-h-32 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white p-1 cursor-zoom-in"
                                            />
                                        )}
                                    </div>
                                </div>

                                {/* Paired Chips */}
                                <div className="pt-1.5 border-t border-neutral-200/70 dark:border-neutral-700/60 flex flex-wrap items-center gap-1.5">
                                    {props.mode === 'single' ? (
                                        singleRight ? (
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    handleSinglePair(item.id, '');
                                                }}
                                                className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold cursor-pointer ${pal.chip}`}
                                                title="Klik untuk melepas pasangan"
                                            >
                                                <span>&harr; {singleRight.code}.</span>
                                                <span className="truncate max-w-[180px]">{singleRight.teks}</span>
                                                <X className="w-3.5 h-3.5 shrink-0 opacity-75 hover:opacity-100" />
                                            </button>
                                        ) : (
                                            <span
                                                className={`text-[11px] font-medium ${
                                                    isActive ? 'text-blue-600 dark:text-blue-400 font-bold animate-pulse' : 'text-neutral-400'
                                                }`}
                                            >
                                                {isActive ? 'Pilih pasangan di kolom kanan →' : 'Belum dipasangkan'}
                                            </span>
                                        )
                                    ) : multiTokens.length > 0 ? (
                                        multiTokens.map((tok) => {
                                            const r = rightByToken.get(tok);
                                            return (
                                                <button
                                                    key={tok}
                                                    type="button"
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        handleMultiToggle(item.id, tok);
                                                    }}
                                                    className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-lg border text-xs font-bold cursor-pointer ${pal.chip}`}
                                                    title="Klik untuk menghapus"
                                                >
                                                    <span>{r?.code ?? tok}</span>
                                                    <X className="w-3 h-3" />
                                                </button>
                                            );
                                        })
                                    ) : (
                                        <span
                                            className={`text-[11px] font-medium ${
                                                isActive ? 'text-blue-600 dark:text-blue-400 font-bold animate-pulse' : 'text-neutral-400'
                                            }`}
                                        >
                                            {isActive ? 'Pilih pasangan di kolom kanan →' : 'Belum ada pasangan'}
                                        </span>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>

                {/* Right Column */}
                <div className="space-y-2.5 relative z-20">
                    <div className="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 px-1">
                        Kolom Kanan &bull; Pilihan Pasangan
                    </div>
                    {right.map((r) => {
                        let linkedLeftItems: MatchingLeftItem[] = [];
                        if (props.mode === 'single') {
                            const entry = Object.entries(props.selectedPairs).find(([, tok]) => tok === r.token);
                            if (entry) {
                                const found = left.find((l) => l.id === Number(entry[0]));
                                if (found) linkedLeftItems = [found];
                            }
                        } else {
                            linkedLeftItems = left.filter((l) =>
                                (props.multiSelections[String(l.id)] ?? []).includes(r.token),
                            );
                        }

                        const primaryLeft = linkedLeftItems[0];
                        const pal = primaryLeft ? leftPaletteMap.get(primaryLeft.id) ?? PALETTES[0] : null;
                        const isLinkedToActive =
                            props.mode === 'multi' &&
                            activeLeftId !== null &&
                            (props.multiSelections[String(activeLeftId)] ?? []).includes(r.token);

                        return (
                            <button
                                key={r.token}
                                type="button"
                                onClick={() => {
                                    if (!activeLeftId) return;
                                    if (props.mode === 'single') {
                                        handleSinglePair(activeLeftId, r.token);
                                    } else {
                                        handleMultiToggle(activeLeftId, r.token);
                                    }
                                }}
                                className={`relative w-full flex items-start gap-2.5 p-3.5 rounded-xl border-2 text-left transition-all cursor-pointer active:scale-[0.99] ${
                                    pal
                                        ? pal.card
                                        : activeLeftId
                                          ? 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50 hover:border-blue-400 dark:hover:border-blue-500'
                                          : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-800/50'
                                } ${isLinkedToActive ? 'ring-2 ring-blue-500/40' : ''}`}
                            >
                                {/* Desktop Left Anchor Dot */}
                                <span
                                    ref={(el) => {
                                        rightDotRefs.current[r.token] = el;
                                    }}
                                    className={`hidden lg:block absolute -left-2 top-1/2 -translate-y-1/2 w-3.5 h-3.5 rounded-full border-2 transition-transform ${
                                        pal
                                            ? `${pal.dot} scale-110`
                                            : 'bg-neutral-300 dark:bg-neutral-600 border-white dark:border-neutral-900'
                                    }`}
                                />

                                <span
                                    className={`w-7 h-7 rounded-lg font-bold text-xs flex items-center justify-center shrink-0 ${
                                        pal
                                            ? pal.badge
                                            : 'bg-neutral-100 dark:bg-neutral-700 text-neutral-800 dark:text-neutral-200'
                                    }`}
                                >
                                    {r.code}
                                </span>
                                <div className="flex-1 min-w-0 space-y-2">
                                    <div className={`${fontSizeClass} leading-snug`}>
                                        <KatexText text={r.teks} />
                                    </div>
                                    {r.gambar && (
                                        <img
                                            src={r.gambar}
                                            alt={`Pilihan ${r.code}`}
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                onZoomImage(r.gambar!, `Gambar Pilihan ${r.code}`);
                                            }}
                                            className="max-h-32 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white p-1 cursor-zoom-in"
                                        />
                                    )}
                                    {linkedLeftItems.length > 0 && (
                                        <div className="flex flex-wrap gap-1 pt-0.5">
                                            {linkedLeftItems.map((lItem) => {
                                                const itemPal = leftPaletteMap.get(lItem.id) ?? PALETTES[0];
                                                return (
                                                    <span
                                                        key={lItem.id}
                                                        className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[11px] font-bold ${itemPal.chip}`}
                                                    >
                                                        <Unlink className="w-2.5 h-2.5 opacity-70" />
                                                        #{lItem.label}
                                                    </span>
                                                );
                                            })}
                                        </div>
                                    )}
                                </div>
                            </button>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
