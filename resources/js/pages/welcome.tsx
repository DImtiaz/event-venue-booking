import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import { dashboard, login } from '@/routes';

// Placeholder public home. The full public site ships in phase 8.
export default function Welcome() {
    const { t } = useTranslation();
    const { auth, name } = usePage().props;

    return (
        <>
            <Head title={name} />
            <div className="flex min-h-svh flex-col bg-background">
                <header className="flex items-center justify-between px-6 py-4">
                    <div className="flex items-center gap-2 font-semibold">
                        <AppLogoIcon className="size-6 fill-current" />
                        {name}
                    </div>
                    <LanguageSwitcher />
                </header>
                <main className="flex flex-1 flex-col items-center justify-center gap-6 px-6 text-center">
                    <h1 className="max-w-xl text-3xl font-semibold tracking-tight sm:text-4xl">
                        {t('Hall booking, without the diary.')}
                    </h1>
                    <Button asChild size="lg">
                        {auth.user ? (
                            <Link href={dashboard()}>
                                {t('Go to dashboard')}
                            </Link>
                        ) : (
                            <Link href={login()}>{t('Staff login')}</Link>
                        )}
                    </Button>
                </main>
            </div>
        </>
    );
}
