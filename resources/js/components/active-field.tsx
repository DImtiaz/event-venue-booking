import { useState } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/lib/i18n';

/** "Active" checkbox that always submits is_active as 1 or 0. */
export function ActiveField({
    defaultChecked,
    hint,
}: {
    defaultChecked: boolean;
    hint?: string;
}) {
    const { t } = useTranslation();
    const [checked, setChecked] = useState(defaultChecked);

    return (
        <div className="flex items-start gap-3">
            <input type="hidden" name="is_active" value={checked ? '1' : '0'} />
            <Checkbox
                id="is_active"
                checked={checked}
                onCheckedChange={(value) => setChecked(value === true)}
            />
            <div className="grid gap-1">
                <Label htmlFor="is_active">{t('Active')}</Label>
                {hint && (
                    <p className="text-sm text-muted-foreground">{hint}</p>
                )}
            </div>
        </div>
    );
}
