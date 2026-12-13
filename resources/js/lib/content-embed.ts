/**
 * Pratinjau konten tayang dari link-nya, tanpa API/token: Instagram dan TikTok lewat
 * halaman embed resminya, YouTube lewat gambar thumbnail publik.
 */
export type ContentProvider = 'instagram' | 'tiktok' | 'youtube';

export type ContentEmbed =
    | { provider: 'instagram'; kind: 'iframe'; src: string; label: string }
    | { provider: 'tiktok'; kind: 'iframe'; src: string; label: string }
    | { provider: 'youtube'; kind: 'image'; src: string; label: string };

const LABELS: Record<ContentProvider, string> = {
    instagram: 'Instagram',
    tiktok: 'TikTok',
    youtube: 'YouTube',
};

function parse(url: string): URL | null {
    try {
        const parsed = new URL(url);
        return parsed.protocol === 'http:' || parsed.protocol === 'https:' ? parsed : null;
    } catch {
        return null;
    }
}

function host(url: URL): string {
    return url.hostname.toLowerCase().replace(/^(www|m|vm|vt)\./, '');
}

export function contentEmbed(url: string | null | undefined): ContentEmbed | null {
    const parsed = url ? parse(url) : null;
    if (!parsed) return null;

    const domain = host(parsed);
    const segments = parsed.pathname.split('/').filter(Boolean);

    if (domain === 'instagram.com') {
        // /p/CODE, /reel/CODE, /reels/CODE, /tv/CODE, juga /{username}/reel/CODE.
        const index = segments.findIndex((s) => ['p', 'reel', 'reels', 'tv'].includes(s));
        const code = index >= 0 ? segments[index + 1] : undefined;
        if (!code || !/^[\w-]+$/.test(code)) return null;
        const type = segments[index] === 'p' ? 'p' : 'reel';
        return { provider: 'instagram', kind: 'iframe', src: `https://www.instagram.com/${type}/${code}/embed/`, label: LABELS.instagram };
    }

    if (domain === 'tiktok.com') {
        // /@username/video/ID atau /@username/photo/ID; link pendek (vt.tiktok.com) tidak memuat ID.
        const index = segments.findIndex((s) => s === 'video' || s === 'photo');
        const id = index >= 0 ? segments[index + 1] : undefined;
        if (!id || !/^\d+$/.test(id)) return null;
        return {
            provider: 'tiktok',
            kind: 'iframe',
            src: `https://www.tiktok.com/player/v1/${id}?controls=0&progress_bar=0&play_button=0&volume_control=0&fullscreen_button=0&timestamp=0&music_info=0&description=0&rel=0&native_context_menu=0&closed_caption=0`,
            label: LABELS.tiktok,
        };
    }

    if (domain === 'youtube.com' || domain === 'youtu.be' || domain === 'music.youtube.com') {
        let id: string | null | undefined = null;
        if (domain === 'youtu.be') {
            id = segments[0];
        } else if (segments[0] === 'shorts' || segments[0] === 'live' || segments[0] === 'embed') {
            id = segments[1];
        } else {
            id = parsed.searchParams.get('v');
        }
        if (!id || !/^[\w-]{6,}$/.test(id)) return null;
        return { provider: 'youtube', kind: 'image', src: `https://i.ytimg.com/vi/${id}/hqdefault.jpg`, label: LABELS.youtube };
    }

    return null;
}

/** Nama situs untuk link yang tidak bisa dipratinjau, mis. "facebook.com". */
export function linkDomain(url: string): string {
    const parsed = parse(url);
    return parsed ? host(parsed) : url;
}
