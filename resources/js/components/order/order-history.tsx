import type { OrderHistoryEntry } from '@/types/order';

export function OrderHistory({ history }: { history: OrderHistoryEntry[] }) {
    return (
        <ol className="space-y-3 border-l pl-4">
            {history.map((entry) => (
                <li key={entry.id} className="relative">
                    <span
                        className="absolute top-1.5 -left-[21px] size-2.5 rounded-full bg-primary"
                        aria-hidden
                    />
                    <p className="text-sm font-medium">
                        {entry.to_status_label}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {entry.created_at_display}
                    </p>
                    {entry.is_exception && (
                        <p className="text-xs font-medium text-primary">
                            Pengecualian owner
                        </p>
                    )}
                    {entry.reason && (
                        <p className="text-xs text-muted-foreground">
                            Alasan: {entry.reason}
                        </p>
                    )}
                </li>
            ))}
        </ol>
    );
}
