import { Building2 } from 'lucide-react';
import { cn } from '@/lib/utils';

/** A hall's photo, or a patterned panel with its name when none is uploaded. */
export function HallPhoto({
    src,
    name,
    className,
}: {
    src?: string;
    name: string;
    className?: string;
}) {
    if (src) {
        return (
            <img
                src={src}
                alt={name}
                loading="lazy"
                className={cn('size-full object-cover', className)}
            />
        );
    }

    return (
        <div
            role="img"
            aria-label={name}
            className={cn(
                'flex size-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-rose-900 via-rose-800 to-amber-700 text-amber-50',
                className,
            )}
            style={{
                backgroundImage:
                    'radial-gradient(circle at 20% 20%, rgb(255 255 255 / 0.12) 0 2px, transparent 3px), radial-gradient(circle at 70% 60%, rgb(255 255 255 / 0.08) 0 2px, transparent 3px), linear-gradient(135deg, #881337, #9f1239 45%, #b45309)',
                backgroundSize: '28px 28px, 36px 36px, 100% 100%',
            }}
        >
            <Building2 className="size-8 opacity-80" />
            <span className="px-4 text-center text-sm font-medium tracking-wide opacity-90">
                {name}
            </span>
        </div>
    );
}
