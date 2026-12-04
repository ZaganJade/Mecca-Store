import {
    CheckCircle2,
    CircleSlash,
    Clock,
    PackageCheck,
    PauseCircle,
    RotateCcw,
    Truck,
    TriangleAlert,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { OrderStatus } from '@/types/order';

const tones: Record<OrderStatus, { icon: LucideIcon; className: string }> = {
    pending_payment: { icon: Clock, className: 'bg-amber-100 text-amber-900' },
    confirmed: { icon: CheckCircle2, className: 'bg-sky-100 text-sky-900' },
    on_hold: { icon: PauseCircle, className: 'bg-orange-100 text-orange-900' },
    processing: { icon: PackageCheck, className: 'bg-sky-100 text-sky-900' },
    packed: { icon: PackageCheck, className: 'bg-sky-100 text-sky-900' },
    shipped: { icon: Truck, className: 'bg-indigo-100 text-indigo-900' },
    delivered: {
        icon: CheckCircle2,
        className: 'bg-emerald-100 text-emerald-900',
    },
    completed: {
        icon: CheckCircle2,
        className: 'bg-emerald-100 text-emerald-900',
    },
    delivery_failed: {
        icon: TriangleAlert,
        className: 'bg-red-100 text-red-900',
    },
    returning_to_sender: {
        icon: RotateCcw,
        className: 'bg-orange-100 text-orange-900',
    },
    returned_to_sender: {
        icon: RotateCcw,
        className: 'bg-muted text-muted-foreground',
    },
    cancelled: {
        icon: CircleSlash,
        className: 'bg-muted text-muted-foreground',
    },
    expired: { icon: CircleSlash, className: 'bg-muted text-muted-foreground' },
};

/** Status tampil dengan teks, ikon, dan warna sekaligus (UI-07). */
export function OrderStatusBadge({
    status,
    label,
    className,
}: {
    status: OrderStatus;
    label: string;
    className?: string;
}) {
    const tone = tones[status];
    const Icon = tone.icon;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-medium whitespace-nowrap',
                tone.className,
                className,
            )}
        >
            <Icon className="size-3.5" aria-hidden />
            {label}
        </span>
    );
}
