import { cn } from '@/lib/utils';
import { CaretDownIcon } from '@phosphor-icons/react';
import * as React from 'react';

/** Select bawaan browser bergaya design system — ringan dan nyaman di mobile. */
const NativeSelect = React.forwardRef<HTMLSelectElement, React.ComponentProps<'select'>>(({ className, children, ...props }, ref) => (
    <div className="relative">
        <select
            ref={ref}
            className={cn(
                'border-outline-input bg-surface-container-lowest text-on-surface text-body-md flex h-10 shadow-[0_1px_2px_rgba(15,40,55,0.04)] transition-[border-color,box-shadow] duration-150 w-full cursor-pointer appearance-none rounded border py-2 pr-10 pl-3.5',
                'focus-visible:border-primary focus-visible:ring-primary/12 focus-visible:ring-4 focus-visible:outline-hidden',
                'aria-invalid:border-error disabled:cursor-not-allowed disabled:opacity-50',
                className,
            )}
            {...props}
        >
            {children}
        </select>
        <CaretDownIcon className="text-on-surface-variant pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2" aria-hidden="true" />
    </div>
));
NativeSelect.displayName = 'NativeSelect';

export { NativeSelect };
