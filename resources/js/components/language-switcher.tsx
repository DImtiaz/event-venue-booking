import { router } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/locale';
import type { Locale } from '@/types';

const LOCALES: { value: Locale; label: string }[] = [
    { value: 'en', label: 'English' },
    { value: 'bn', label: 'বাংলা' },
];

export function LanguageSwitcher() {
    const { t, locale } = useTranslation();

    const change = (value: string) => {
        if (value === locale) {
            return;
        }

        router.post(update.url(), { locale: value }, { preserveScroll: true });
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="sm" className="gap-2">
                    <Languages className="size-4" />
                    <span className="sr-only sm:not-sr-only">
                        {locale === 'bn' ? 'বাংলা' : 'English'}
                    </span>
                    <span className="sr-only">{t('Language')}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuRadioGroup value={locale} onValueChange={change}>
                    {LOCALES.map((option) => (
                        <DropdownMenuRadioItem
                            key={option.value}
                            value={option.value}
                            lang={option.value}
                        >
                            {option.label}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
