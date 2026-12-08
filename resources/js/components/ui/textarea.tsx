import * as React from 'react';

import { cn } from '@/lib/utils';

/** Textarea dengan gaya yang sama dengan Input. */
const Textarea = React.forwardRef<HTMLTextAreaElement, React.ComponentProps<'textarea'>>(({ className, ...props }, ref) => {
    return (
        <textarea
            className={cn(
                'flex min-h-24 w-full rounded border border-outline-variant bg-surface-container-lowest px-3.5 py-2 text-base text-on-surface placeholder:text-on-surface-variant/70 focus-visible:outline-hidden focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20 aria-invalid:border-error disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                className,
            )}
            ref={ref}
            {...props}
        />
    );
});

Textarea.displayName = 'Textarea';

export { Textarea };
