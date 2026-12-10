import { cn } from '@/lib/utils';

/** Monogram dan wordmark Danis Boutique; satu sumber untuk storefront, admin, dan auth. */
export function BrandMark({
    className,
    showName = true,
    tagline,
    tone = 'default',
}: {
    className?: string;
    showName?: boolean;
    tagline?: string;
    tone?: 'default' | 'inverse';
}) {
    return (
        <span className={cn('inline-flex items-center gap-2.5', className)}>
            <span
                aria-hidden
                className={cn(
                    'grid size-9 shrink-0 place-items-center rounded-xl font-display text-lg leading-none italic shadow-sm',
                    tone === 'inverse'
                        ? 'bg-white/15 text-white ring-1 ring-white/25'
                        : 'bg-primary text-primary-foreground',
                )}
            >
                D
            </span>
            {showName && (
                <span className="grid text-left leading-tight">
                    <span
                        className={cn(
                            'font-display text-[17px] font-medium tracking-tight',
                            tone === 'inverse' && 'text-white',
                        )}
                    >
                        Danis Boutique
                    </span>
                    {tagline && (
                        <span
                            className={cn(
                                'text-[11px] font-medium tracking-[0.14em] uppercase',
                                tone === 'inverse'
                                    ? 'text-white/70'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {tagline}
                        </span>
                    )}
                </span>
            )}
        </span>
    );
}
