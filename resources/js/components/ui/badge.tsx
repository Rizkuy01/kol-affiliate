import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';

import { cn } from '@/lib/utils';

/**
 * Badge status. Warna semantik (success/warning/error) hanya untuk status
 * operasional, dan badge selalu disertai teks (SRS §6.3 butir 2).
 */
const badgeVariants = cva('inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-label-md whitespace-nowrap', {
    variants: {
        variant: {
            default: 'border-transparent bg-primary text-primary-foreground',
            primary: 'border-transparent bg-primary-soft text-on-primary-soft',
            secondary: 'border-transparent bg-secondary-container text-on-secondary-container',
            neutral: 'border-transparent bg-surface-container-high text-on-surface-variant',
            success: 'border-transparent bg-success-container text-on-success-container',
            warning: 'border-transparent bg-warning-container text-on-warning-container',
            error: 'border-transparent bg-error-container text-on-error-container',
            destructive: 'border-transparent bg-destructive text-destructive-foreground',
            outline: 'border-outline-variant text-on-surface',
        },
    },
    defaultVariants: {
        variant: 'default',
    },
});

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement>, VariantProps<typeof badgeVariants> {}

function Badge({ className, variant, ...props }: BadgeProps) {
    return <span className={cn(badgeVariants({ variant }), className)} {...props} />;
}

export { Badge, badgeVariants };
