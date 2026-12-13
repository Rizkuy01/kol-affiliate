import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { EyeIcon, EyeSlashIcon } from '@phosphor-icons/react';
import { forwardRef, useState, type ComponentProps } from 'react';

/** Input password dengan tombol tampilkan/sembunyikan. */
const PasswordInput = forwardRef<HTMLInputElement, Omit<ComponentProps<'input'>, 'type'>>(({ className, ...props }, ref) => {
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative">
            <Input ref={ref} type={visible ? 'text' : 'password'} className={cn('pr-11', className)} {...props} />
            <button
                type="button"
                onClick={() => setVisible((v) => !v)}
                aria-label={visible ? 'Sembunyikan password' : 'Tampilkan password'}
                className="text-on-surface-variant hover:bg-surface-container-low focus-visible:ring-primary absolute top-1/2 right-1.5 flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-sm focus-visible:ring-2 focus-visible:outline-none"
            >
                {visible ? <EyeSlashIcon className="size-4" /> : <EyeIcon className="size-4" />}
            </button>
        </div>
    );
});
PasswordInput.displayName = 'PasswordInput';

export default PasswordInput;
