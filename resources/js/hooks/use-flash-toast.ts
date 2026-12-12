import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

export function useFlashToast(): void {
    useEffect(() => {
        const stopFlash = router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (!data) {
                return;
            }

            toast[data.type](data.message);
        });

        // 429 dari rate limit (SEC-05) tampil sebagai pesan, bukan modal halaman error mentah;
        // halaman dan isi form tetap seperti sebelum dikirim.
        const stopThrottle = router.on('httpException', (event) => {
            const { status, headers } = event.detail.response;

            if (status !== 429) {
                return;
            }

            event.preventDefault();
            const seconds = Number(headers['retry-after']);
            toast.error(
                seconds > 0
                    ? `Terlalu banyak permintaan. Coba lagi dalam ${seconds} detik.`
                    : 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
            );
        });

        return () => {
            stopFlash();
            stopThrottle();
        };
    }, []);
}
