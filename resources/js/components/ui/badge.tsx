import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';

import { cn } from '@/lib/utils';

/**
 * Badge status. Warna semantik (success/warning/error) hanya untuk status
 * operasional, dan badge selalu disertai teks (SRS §6.3 butir 2).
 * `dot` menambahkan titik warna di depan teks untuk badge status.
 */
const badgeVariants = cva('inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-label-md whitespace-nowrap', {
    variants: {
        variant: {
            default: 'bg-primary text-primary-foreground',
            primary: 'bg-primary-soft text-on-primary-soft',
            secondary: 'bg-surface-container text-on-surface-variant',
            neutral: 'bg-surface-container text-on-surface-variant',
            success: 'bg-success-container text-on-success-container',
            warning: 'bg-warning-container text-on-warning-container',
            error: 'bg-error-container text-on-error-container',
            destructive: 'bg-destructive text-destructive-foreground',
            outline: 'border border-outline-variant bg-surface-container-lowest text-on-surface',
        },
    },
    defaultVariants: {
        variant: 'default',
    },
});

const dotColors: Record<string, string> = {
    primary: 'bg-primary',
    secondary: 'bg-on-surface-variant',
    neutral: 'bg-outline',
    success: 'bg-success',
    warning: 'bg-warning',
    error: 'bg-error',
};

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement>, VariantProps<typeof badgeVariants> {
    dot?: boolean;
}

function Badge({ className, variant, dot = false, children, ...props }: BadgeProps) {
    return (
        <span className={cn(badgeVariants({ variant }), className)} {...props}>
            {dot && <span className={cn('size-1.5 shrink-0 rounded-full', dotColors[variant ?? 'primary'] ?? 'bg-current')} aria-hidden="true" />}
            {children}
        </span>
    );
}

export { Badge, badgeVariants };
