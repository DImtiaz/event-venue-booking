import { Link, usePage } from '@inertiajs/react';
import { MapPin, Phone } from 'lucide-react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import { dashboard, home, login } from '@/routes';
import { create as enquiry } from '@/routes/enquiry';
import type { PublicVenue } from '@/types';

/** Header and footer for the public site. Pages pass the venue in their props. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { t, locale } = useTranslation();
    const { auth, venue } = usePage<{ venue: PublicVenue }>().props;
    const venueName =
        locale === 'bn' && venue.name_bn ? venue.name_bn : venue.name;

    return (
        <div className="flex min-h-svh flex-col bg-stone-50 text-stone-900 dark:bg-stone-950 dark:text-stone-100">
            <header className="sticky top-0 z-30 border-b border-stone-200/70 bg-stone-50/90 backdrop-blur dark:border-stone-800 dark:bg-stone-950/90">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 font-semibold tracking-tight"
                    >
                        {venue.logo_url ? (
                            <img
                                src={venue.logo_url}
                                alt=""
                                className="size-8 rounded object-contain"
                            />
                        ) : (
                            <AppLogoIcon className="size-7 fill-rose-800 dark:fill-rose-300" />
                        )}
                        <span className="truncate">{venueName}</span>
                    </Link>
                    <nav className="flex items-center gap-1 sm:gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            className="hidden sm:inline-flex"
                            asChild
                        >
                            <a href={`${home.url()}#halls`}>{t('Halls')}</a>
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            className="hidden sm:inline-flex"
                            asChild
                        >
                            <a href={`${home.url()}#packages`}>
                                {t('Packages')}
                            </a>
                        </Button>
                        <LanguageSwitcher />
                        <Button
                            size="sm"
                            className="bg-rose-800 text-white hover:bg-rose-900"
                            asChild
                        >
                            <Link href={enquiry()}>{t('Enquire')}</Link>
                        </Button>
                    </nav>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="border-t border-stone-200 bg-stone-100 dark:border-stone-800 dark:bg-stone-900">
                <div className="mx-auto grid max-w-6xl gap-6 px-4 py-10 text-sm sm:grid-cols-[1fr_auto] sm:px-6">
                    <div className="grid gap-2">
                        <p className="font-semibold">{venueName}</p>
                        <p className="flex items-start gap-2 text-stone-600 dark:text-stone-400">
                            <MapPin className="mt-0.5 size-4 shrink-0" />
                            {venue.address}
                        </p>
                        <p className="flex items-center gap-2 text-stone-600 dark:text-stone-400">
                            <Phone className="size-4" />
                            <a
                                href={`tel:${venue.phone}`}
                                className="tabular-nums hover:underline"
                            >
                                {venue.phone}
                            </a>
                        </p>
                    </div>
                    <div className="flex items-end">
                        <Link
                            href={auth.user ? dashboard() : login()}
                            className="text-stone-500 hover:underline"
                        >
                            {auth.user
                                ? t('Go to dashboard')
                                : t('Staff login')}
                        </Link>
                    </div>
                </div>
            </footer>
        </div>
    );
}
