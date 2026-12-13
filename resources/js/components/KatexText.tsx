import { useMemo } from 'react';
import katex from 'katex';
import 'katex/dist/katex.min.css';
import 'katex/dist/contrib/mhchem.mjs';

interface KatexTextProps {
    text: string;
    className?: string;
}

type Token = { type: 'text' | 'inline' | 'display'; value: string };

/**
 * Tokenize prose mixed with KaTeX display ($$...$$, \[...\]) and inline ($...$, \(...\))
 * including mhchem chemistry equations (\ce{...}). Escaped \$ is treated as literal prose.
 */
function tokenizeMath(input: string): Token[] {
    const tokens: Token[] = [];
    const regex = /(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|(?<!\\)\$(?:\\.|[^$\n\\])+?(?<!\\)\$)/g;
    let lastIndex = 0;
    let match: RegExpExecArray | null;

    while ((match = regex.exec(input)) !== null) {
        if (match.index > lastIndex) {
            tokens.push({
                type: 'text',
                value: input.slice(lastIndex, match.index).replace(/\\\$/g, '$'),
            });
        }
        const raw = match[0];
        if (raw.startsWith('$$') && raw.endsWith('$$')) {
            tokens.push({ type: 'display', value: raw.slice(2, -2) });
        } else if (raw.startsWith('\\[') && raw.endsWith('\\]')) {
            tokens.push({ type: 'display', value: raw.slice(2, -2) });
        } else if (raw.startsWith('\\(') && raw.endsWith('\\)')) {
            tokens.push({ type: 'inline', value: raw.slice(2, -2) });
        } else {
            tokens.push({ type: 'inline', value: raw.slice(1, -1) });
        }
        lastIndex = regex.lastIndex;
    }

    if (lastIndex < input.length) {
        tokens.push({
            type: 'text',
            value: input.slice(lastIndex).replace(/\\\$/g, '$'),
        });
    }
    return tokens;
}

export function KatexText({ text, className = '' }: KatexTextProps) {
    const parts = useMemo(() => {
        if (!text) return [];
        return tokenizeMath(text);
    }, [text]);

    return (
        <span dir="auto" className={`math-content whitespace-pre-wrap ${className}`}>
            {parts.map((part, idx) => {
                if (part.type === 'text') {
                    return <span key={idx}>{part.value}</span>;
                }
                try {
                    const html = katex.renderToString(part.value.trim(), {
                        displayMode: part.type === 'display',
                        throwOnError: false,
                        errorColor: '#dc2626',
                        strict: false,
                    });
                    return (
                        <span
                            key={idx}
                            dir="ltr"
                            className={
                                part.type === 'display' ? 'block my-2 overflow-x-auto max-w-full' : 'inline-block'
                            }
                            dangerouslySetInnerHTML={{ __html: html }}
                        />
                    );
                } catch {
                    return <code key={idx}>{part.value}</code>;
                }
            })}
        </span>
    );
}
