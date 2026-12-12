import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

/**
 * Wordmark raksasa yang naik huruf demi huruf saat footer masuk layar.
 *
 * Huruf mulai dari translateY(100%) di dalam wadah ber-overflow-hidden, lalu
 * bergeser ke posisi akhir dengan jeda berurutan. Animasi hanya dipicu sekali.
 * Saat pengguna memilih reduced motion, teks langsung tampil tanpa gerak.
 */
export function WordmarkReveal({
    text,
    className,
}: {
    text: string;
    className?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const [revealed, setRevealed] = useState(false);

    useEffect(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setRevealed(true);

            return;
        }

        const node = ref.current;

        if (!node) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    setRevealed(true);
                    observer.disconnect();
                }
            },
            { threshold: 0.35 },
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={ref}
            aria-hidden="true"
            className={cn(
                'pointer-events-none flex select-none justify-center overflow-hidden',
                className,
            )}
        >
            {text.split('').map((letter, index) => (
                <span
                    key={`${letter}-${index}`}
                    className={cn(
                        'inline-block transition-[opacity,transform] duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none',
                        revealed
                            ? 'translate-y-0 opacity-100'
                            : 'translate-y-full opacity-0',
                    )}
                    style={{ transitionDelay: `${index * 45}ms` }}
                >
                    {letter === ' ' ? '\u00A0' : letter}
                </span>
            ))}
        </div>
    );
}
