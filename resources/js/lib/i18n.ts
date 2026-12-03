import { usePage } from '@inertiajs/react';
import type { Locale } from '@/types';

export type TranslateFn = (
    key: string,
    replacements?: Record<string, string | number>,
) => string;

/**
 * Translation helper fed by the `translations` shared prop (lang/{locale}.json).
 * Falls back to the key itself, so English strings double as keys.
 */
export function useTranslation(): { t: TranslateFn; locale: Locale } {
    const { translations, locale } = usePage().props;

    const t: TranslateFn = (key, replacements = {}) => {
        let line = translations[key] ?? key;

        for (const [name, value] of Object.entries(replacements)) {
            line = line.replaceAll(`:${name}`, String(value));
        }

        return line;
    };

    return { t, locale };
}
