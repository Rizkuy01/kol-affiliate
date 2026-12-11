import NotificationFeed, { type NotificationFeedProps } from '@/components/notifications/notification-feed';
import PageHeader from '@/components/page-header';
import InternalLayout from '@/layouts/internal-layout';
import { Head } from '@inertiajs/react';

export default function InternalNotifications(props: NotificationFeedProps) {
    return (
        <InternalLayout breadcrumbs={[{ title: 'Notifikasi' }]}>
            <Head title="Notifikasi" />
            <PageHeader title="Notifikasi" description="Pemberitahuan pembayaran, deadline konten, dan pengiriman yang perlu ditindaklanjuti." />
            <NotificationFeed area="internal" {...props} />
        </InternalLayout>
    );
}
