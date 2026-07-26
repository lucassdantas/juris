import { router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { NotificationItem } from '@/types/calendar';

function markRead(id: string) {
    router.post(route('notifications.read', id), {}, { preserveScroll: true });
}

function markAll() {
    router.post(route('notifications.read-all'), {}, { preserveScroll: true });
}

function DigestBody({ item }: { item: NotificationItem }) {
    return (
        <button
            type="button"
            onClick={() => !item.read && markRead(item.id)}
            className={cn('hover:bg-muted/60 w-full rounded-md p-2 text-left transition-colors', !item.read && 'bg-accent/5')}
        >
            <p className="flex items-center gap-2 text-sm font-medium">
                {!item.read && <span className="bg-accent size-2 shrink-0 rounded-full" aria-hidden />}
                {item.data.title}
            </p>
            {item.data.items && item.data.items.length > 0 && (
                // The backend already puts the recipient's own deadlines first;
                // the marker says which ones are theirs without hiding the rest.
                <ul className="text-muted-foreground mt-1 space-y-0.5 text-xs">
                    {item.data.items.slice(0, 4).map((deadline, index) => (
                        <li key={index} className={cn('truncate', deadline.mine && 'text-foreground font-medium')}>
                            {deadline.mine && <span className="text-accent mr-1">•</span>}
                            {deadline.label}: {deadline.title}
                            {deadline.case && ` · ${deadline.case}`}
                        </li>
                    ))}
                </ul>
            )}
        </button>
    );
}

/** The sino (bell) in the top bar. Reads the shared `notifications` prop. */
export function NotificationBell() {
    const { notifications } = usePage<SharedData>().props;
    const unread = notifications?.unread_count ?? 0;
    const items = notifications?.items ?? [];

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" className="relative" aria-label="Notificações">
                    <Bell className="size-5" />
                    {unread > 0 && (
                        <span className="bg-deadline-danger absolute -top-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full text-[10px] font-semibold text-white">
                            {unread > 9 ? '9+' : unread}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80 p-2">
                <div className="flex items-center justify-between px-1 pb-2">
                    <span className="font-serif text-base font-semibold">Notificações</span>
                    {unread > 0 && (
                        <button type="button" onClick={markAll} className="text-muted-foreground hover:text-foreground text-xs">
                            Marcar todas como lidas
                        </button>
                    )}
                </div>

                {items.length === 0 ? (
                    <p className="text-muted-foreground px-1 py-6 text-center text-sm">Nada por aqui ainda.</p>
                ) : (
                    <div className="flex max-h-96 flex-col gap-1 overflow-y-auto">
                        {items.map((item) => (
                            <DigestBody key={item.id} item={item} />
                        ))}
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
