import { type ClassValue, clsx } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/**
 * Skala tipografi design system (resources/css/app.css). Tanpa ini tailwind-merge
 * mengira `text-label-lg` adalah warna teks dan membuangnya saat digabung dengan
 * `text-on-surface`, sehingga ukuran font kembali ke 16px.
 */
const twMerge = extendTailwindMerge({
    extend: {
        theme: {
            text: [
                'display-lg',
                'headline-lg',
                'headline-md',
                'headline-sm',
                'title-md',
                'title-sm',
                'body-lg',
                'body-md',
                'body-sm',
                'label-lg',
                'label-md',
                'label-sm',
                'mono-md',
            ],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}
