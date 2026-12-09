import { Button } from '@/components/ui/button';
import InternalLayout from '@/layouts/internal-layout';
import PortalLayout from '@/layouts/portal-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Construction } from 'lucide-react';

interface Props {
    page: {
        area: 'internal' | 'portal';
        section: string | null;
        title: string;
        description: string;
    };
}

/** Halaman sementara untuk menu yang modulnya belum dibuat (ComingSoonController). */
export default function ComingSoon({ page }: Props) {
    const isPortal = page.area === 'portal';
    const content = (
        <>
            <Head title={page.title} />
            <section className="panel flex flex-col items-center px-6 py-14 text-center md:py-20">
                <span className="bg-amber-soft text-on-amber-soft inline-flex size-16 items-center justify-center rounded-2xl" aria-hidden="true">
                    <Construction className="size-8" />
                </span>
                <p className="text-label-md text-on-surface-variant mt-5">{page.section ?? 'Segera hadir'}</p>
                <h1 className="text-headline-md text-on-surface mt-1">{page.title}</h1>
                <p className="text-body-lg text-on-surface mt-3 font-medium">Halaman ini sedang dikembangkan.</p>
                <p className="text-body-md text-on-surface-variant mt-1 max-w-md">{page.description}</p>
                <Button variant="outline" className="mt-6" asChild>
                    <Link href={route(isPortal ? 'portal.home' : 'internal.dashboard')}>
                        <ArrowLeft />
                        {isPortal ? 'Kembali ke Beranda' : 'Kembali ke Dashboard'}
                    </Link>
                </Button>
            </section>
        </>
    );

    if (isPortal) {
        return <PortalLayout title={page.title}>{content}</PortalLayout>;
    }

    const breadcrumbs = page.section && page.section !== page.title ? [{ title: page.section }, { title: page.title }] : [{ title: page.title }];

    return <InternalLayout breadcrumbs={breadcrumbs}>{content}</InternalLayout>;
}
