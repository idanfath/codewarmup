import { formatAgo } from '@/lib/date';

import { formatDuration, formatNumber } from '../lib/format';
import type { SystemSummary } from '../types';
import { StatusDot } from './status-dot';

/** Piston, queue and scheduler as three status rows. */
export function SystemSummaryList({ system }: { system: SystemSummary }) {
    const queueOk =
        system.queue.failed === 0 &&
        (system.queue.oldestSeconds === null ||
            system.queue.oldestSeconds < 600);

    const rows = [
        {
            name: 'Code runner (Piston)',
            ok: system.piston.ok,
            detail: system.piston.ok
                ? `${system.piston.latencyMs} ms · ${system.piston.runtimes.length} bahasa`
                : 'Tidak bisa dihubungi',
        },
        {
            name: 'Antrean',
            ok: queueOk,
            detail: [
                `${formatNumber(system.queue.pending)} menunggu`,
                system.queue.oldestSeconds !== null &&
                    `tertua ${formatDuration(system.queue.oldestSeconds)}`,
                system.queue.failed > 0 &&
                    `${formatNumber(system.queue.failed)} gagal`,
            ]
                .filter(Boolean)
                .join(' · '),
        },
        {
            name: 'Scheduler',
            ok: system.scheduler.ok,
            detail: system.scheduler.lastRun
                ? `Terakhir jalan ${formatAgo(system.scheduler.lastRun)}`
                : 'Belum pernah jalan',
        },
    ];

    return (
        <ul className="flex flex-col divide-y">
            {rows.map((row) => (
                <li
                    key={row.name}
                    className="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
                >
                    <StatusDot ok={row.ok} />
                    <span className="text-sm font-medium">{row.name}</span>
                    <span className="ml-auto text-right text-xs text-muted-foreground">
                        {row.detail}
                    </span>
                </li>
            ))}
        </ul>
    );
}
