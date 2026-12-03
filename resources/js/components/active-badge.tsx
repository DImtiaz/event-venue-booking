import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/lib/i18n';

export function ActiveBadge({ active }: { active: boolean }) {
    const { t } = useTranslation();

    return active ? (
        <Badge variant="secondary">{t('Active')}</Badge>
    ) : (
        <Badge variant="outline" className="text-muted-foreground">
            {t('Inactive')}
        </Badge>
    );
}
