import AppLogoIcon from './app-logo-icon';

export default function AppLogo({ subtitle }: { subtitle?: string | null }) {
    return (
        <span className="flex min-w-0 items-center gap-3">
            <AppLogoIcon />
            <span className="min-w-0">
                <span className="text-title-sm text-on-surface block leading-tight">KOL &amp; Affiliate</span>
                {subtitle && <span className="text-body-sm text-on-surface-variant block truncate">{subtitle}</span>}
            </span>
        </span>
    );
}
