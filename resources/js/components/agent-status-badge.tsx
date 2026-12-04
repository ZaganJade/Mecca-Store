import { cn } from '@/lib/utils';
import type { AgentApplication } from '@/types/customer';

const tones: Record<AgentApplication['status'], string> = {
    pending: 'bg-amber-100 text-amber-900',
    active: 'bg-emerald-100 text-emerald-900',
    suspended: 'bg-orange-100 text-orange-900',
    rejected: 'bg-muted text-muted-foreground',
};

export function AgentStatusBadge({
    status,
    label,
}: {
    status: AgentApplication['status'];
    label: string;
}) {
    return (
        <span
            className={cn(
                'rounded-full px-2 py-1 text-xs font-medium whitespace-nowrap',
                tones[status],
            )}
        >
            {label}
        </span>
    );
}
