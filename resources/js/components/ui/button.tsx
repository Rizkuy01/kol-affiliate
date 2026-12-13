import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';

import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'pointer-coarse:min-h-11 inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded text-label-lg ring-offset-background transition-[background-color,box-shadow,color] duration-150 ease-out not-disabled:active:translate-y-px focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground shadow-[0_1px_2px_rgba(0,83,106,0.3),inset_0_1px_0_rgba(255,255,255,0.12)] hover:bg-primary-strong',
                destructive: 'bg-destructive text-destructive-foreground shadow-[0_1px_2px_rgba(147,0,10,0.3)] hover:bg-destructive/90',
                outline: 'border border-outline-input bg-surface-container-lowest text-on-surface shadow-[0_1px_2px_rgba(15,40,55,0.05)] hover:bg-surface-container-low hover:border-outline-input',
                secondary: 'bg-primary-soft text-on-primary-soft hover:bg-primary-soft/70',
                ghost: 'text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface',
                link: 'text-primary underline-offset-4 hover:underline',
            },
            size: {
                default: 'h-10 px-4 py-2',
                sm: 'h-9 rounded px-3',
                lg: 'h-11 rounded px-8',
                icon: 'h-10 w-10 pointer-coarse:min-w-11',
                'icon-sm': 'h-9 w-9 pointer-coarse:min-w-11',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

export interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(({ className, variant, size, asChild = false, ...props }, ref) => {
    const Comp = asChild ? Slot : 'button';
    return <Comp className={cn(buttonVariants({ variant, size, className }))} ref={ref} {...props} />;
});
Button.displayName = 'Button';

export { Button, buttonVariants };
