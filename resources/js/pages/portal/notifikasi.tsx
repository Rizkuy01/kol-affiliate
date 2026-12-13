import NotificationFeed, { type NotificationFeedProps } from '@/components/notifications/notification-feed';
import PortalLayout from '@/layouts/portal-layout';
import { Head } from '@inertiajs/react';

export default function PortalNotifications(props: NotificationFeedProps) {
    return (
        <PortalLayout title="Notifikasi" heading>
            <Head title="Notifikasi" />
            <NotificationFeed area="portal" {...props} />
        </PortalLayout>
    );
}
