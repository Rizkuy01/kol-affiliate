import { DropdownMenuLabel, DropdownMenuRadioGroup, DropdownMenuRadioItem } from '@/components/ui/dropdown-menu';
import { type Appearance, useAppearance } from '@/hooks/use-appearance';
import { DesktopIcon, MoonIcon, SunIcon } from '@phosphor-icons/react';

const OPTIONS: { value: Appearance; label: string; icon: typeof SunIcon }[] = [
    { value: 'light', label: 'Terang', icon: SunIcon },
    { value: 'dark', label: 'Gelap', icon: MoonIcon },
    { value: 'system', label: 'Ikuti perangkat', icon: DesktopIcon },
];

/** Pilihan tema di menu pengguna (internal dan portal). */
export default function AppearanceMenu() {
    const { appearance, update } = useAppearance();

    return (
        <>
            <DropdownMenuLabel className="text-label-md text-on-surface-variant font-normal">Tema</DropdownMenuLabel>
            <DropdownMenuRadioGroup value={appearance} onValueChange={(value) => update(value as Appearance)}>
                {OPTIONS.map(({ value, label, icon: Icon }) => (
                    // Menu tetap terbuka agar hasilnya langsung terlihat.
                    <DropdownMenuRadioItem key={value} value={value} className="cursor-pointer" onSelect={(e) => e.preventDefault()}>
                        <Icon className="mr-2 size-4" aria-hidden="true" />
                        {label}
                    </DropdownMenuRadioItem>
                ))}
            </DropdownMenuRadioGroup>
        </>
    );
}
