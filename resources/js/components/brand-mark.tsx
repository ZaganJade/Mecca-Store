import { cn } from '@/lib/utils';

/** Logo dan nama toko untuk storefront, admin, dan auth. */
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
            <img
                src="/images/danis-boutique-logo.avif"
                alt={showName ? '' : 'Mecca Store'}
                width={36}
                height={36}
                className={cn(
                    'size-9 shrink-0 rounded-xl object-cover shadow-sm',
                    tone === 'inverse' && 'ring-1 ring-white/25',
                )}
            />
            {showName && (
                <span className="grid text-left leading-tight">
                    <span
                        className={cn(
                            'font-display text-[17px] font-medium tracking-tight',
                            tone === 'inverse' && 'text-white',
                        )}
                    >
                        Mecca Store
                    </span>
                    {tagline && (
                        <span
                            className={cn(
                                'text-xs font-medium',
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
