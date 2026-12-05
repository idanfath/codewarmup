import { Link, router } from '@inertiajs/react';
import {
    Ban,
    Check,
    ChevronDown,
    MessageSquare,
    RotateCcw,
    Undo2,
} from 'lucide-react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import admin from '@/routes/admin';

import type { ModerationCase } from '../types';

type Confirm = (options: {
    title: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    destructive?: boolean;
    onConfirm: () => void | Promise<void>;
}) => void;

function visit(run: (done: () => void) => void): Promise<void> {
    return new Promise((resolve) => run(resolve));
}

/**
 * One moderation case: who, which problem, why, and the copied messages
 * (the last one is the message that triggered the warning or closing).
 */
export function ModerationCaseCard({
    item,
    confirm,
}: {
    item: ModerationCase;
    confirm: Confirm;
}) {
    const [open, setOpen] = useState(!item.reviewedAt);
    const reviewed = item.reviewedAt !== null;

    const toggleReviewed = () =>
        router.put(
            admin.moderation.review.url(item.id),
            {},
            { preserveScroll: true },
        );

    const reopen = () =>
        confirm({
            title: 'Buka lagi chat ini?',
            description:
                'Peringatan chat ini kembali ke 0 dan pengguna mendapat notifikasi bahwa chat review-nya dibuka lagi.',
            confirmLabel: 'Buka chat',
            cancelLabel: 'Batal',
            onConfirm: () =>
                visit((done) =>
                    router.post(
                        admin.moderation.reopen.url(item.id),
                        {},
                        { preserveScroll: true, onFinish: done },
                    ),
                ),
        });

    const ban = () =>
        item.user &&
        confirm({
            title: `Blokir ${item.user.name}?`,
            description:
                'Pengguna langsung keluar dan tidak bisa masuk sampai blokirnya dibuka dari halaman Pengguna.',
            confirmLabel: 'Blokir',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: () =>
                visit((done) =>
                    router.put(
                        admin.users.ban.url(item.user!.id),
                        { banned: true },
                        { preserveScroll: true, onFinish: done },
                    ),
                ),
        });

    return (
        <article
            className={cn(
                'flex flex-col gap-4 rounded-3xl border bg-card p-5',
                reviewed && 'opacity-80',
            )}
        >
            <header className="flex flex-wrap items-start gap-3">
                <div className="flex min-w-0 flex-1 flex-col gap-1.5">
                    <div className="flex flex-wrap items-center gap-1.5">
                        <Badge
                            variant={
                                item.type === 'closed'
                                    ? 'destructive'
                                    : 'warning'
                            }
                        >
                            {item.type === 'closed'
                                ? 'Chat ditutup'
                                : 'Peringatan'}
                        </Badge>
                        {reviewed && (
                            <Badge variant="success">Sudah ditinjau</Badge>
                        )}
                        {item.chatClosed && item.type !== 'closed' && (
                            <Badge variant="neutral">
                                Chat sekarang tertutup
                            </Badge>
                        )}
                        {item.user?.banned && (
                            <Badge variant="destructive">
                                Pengguna diblokir
                            </Badge>
                        )}
                    </div>
                    <p className="text-sm">
                        {item.user ? (
                            <Link
                                href={admin.users.show(item.user.id)}
                                className="font-semibold hover:underline"
                            >
                                {item.user.name}
                            </Link>
                        ) : (
                            <span className="font-semibold">Akun terhapus</span>
                        )}
                        {item.user && (
                            <span className="text-muted-foreground">
                                {' '}
                                · {item.user.email}
                            </span>
                        )}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {item.problemTitle ?? 'Soal terhapus'}
                        {item.attemptNumber !== null &&
                            ` · attempt #${item.attemptNumber}`}
                        {` · ${item.chatWarnings} peringatan di chat ini`}
                        {` · ${formatDate(item.createdAt, 'd MMM yyyy, HH:mm')}`}
                    </p>
                </div>
            </header>

            <p className="rounded-lg bg-surface-warm px-3 py-2 text-sm">
                <span className="font-semibold">Alasan AI: </span>
                {item.reason}
            </p>

            <div className="flex flex-col gap-2">
                <button
                    type="button"
                    onClick={() => setOpen(!open)}
                    aria-expanded={open}
                    className="flex w-fit items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground"
                >
                    <MessageSquare className="size-4" aria-hidden="true" />
                    {item.messages.length} pesan disalin
                    <ChevronDown
                        className={cn(
                            'size-4 transition-transform',
                            open && 'rotate-180',
                        )}
                        aria-hidden="true"
                    />
                </button>
                {open && (
                    <ol className="flex flex-col gap-2 border-l-2 border-border pl-3">
                        {item.messages.map((message, index) => {
                            const trigger = index === item.messages.length - 1;

                            return (
                                <li
                                    key={message.id}
                                    className={cn(
                                        'flex flex-col gap-0.5 rounded-lg px-3 py-2 text-sm',
                                        message.role === 'user'
                                            ? 'bg-muted'
                                            : 'bg-transparent',
                                        trigger && 'ring-2 ring-warning/50',
                                    )}
                                >
                                    <span className="text-xs font-semibold text-muted-foreground">
                                        {message.role === 'user'
                                            ? 'Pengguna'
                                            : 'Tutor AI'}
                                        {trigger && ' · pemicu'}
                                    </span>
                                    <p className="max-h-48 overflow-y-auto break-words whitespace-pre-wrap">
                                        {message.content}
                                    </p>
                                </li>
                            );
                        })}
                    </ol>
                )}
            </div>

            <footer className="flex flex-wrap gap-2">
                <Button
                    variant={reviewed ? 'outline' : 'default'}
                    size="sm"
                    onClick={toggleReviewed}
                >
                    {reviewed ? (
                        <Undo2 aria-hidden="true" />
                    ) : (
                        <Check aria-hidden="true" />
                    )}
                    {reviewed
                        ? 'Tandai belum ditinjau'
                        : 'Tandai sudah ditinjau'}
                </Button>
                {item.chatClosed && (
                    <Button variant="outline" size="sm" onClick={reopen}>
                        <RotateCcw aria-hidden="true" />
                        Buka chat lagi
                    </Button>
                )}
                {item.user && !item.user.banned && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="text-destructive hover:text-destructive"
                        onClick={ban}
                    >
                        <Ban aria-hidden="true" />
                        Blokir pengguna
                    </Button>
                )}
            </footer>
        </article>
    );
}
