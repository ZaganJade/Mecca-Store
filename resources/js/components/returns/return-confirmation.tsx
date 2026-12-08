import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export function ReturnConfirmation({
    open,
    onOpenChange,
    title,
    summary,
    processing,
    onConfirm,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    summary: string;
    processing: boolean;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription className="break-words">
                        {summary} Tindakan dicatat di riwayat dan log aktivitas.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={processing}
                        onClick={() => onOpenChange(false)}
                    >
                        Kembali
                    </Button>
                    <Button
                        type="button"
                        className="min-h-11"
                        disabled={processing}
                        onClick={onConfirm}
                    >
                        {processing ? 'Menyimpan…' : 'Ya, konfirmasi'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
