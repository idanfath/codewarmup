import {
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    ZoomIn,
    ZoomOut,
} from 'lucide-react';
import { lazy, Suspense, useEffect, useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

import type { ReviewMaterial } from '../types';

const PdfPages = lazy(() => import('./pdf-pages'));

const ZOOMS = [0.75, 1, 1.25, 1.5, 2];

/** Course material opened from a chat card, inside the page (PDF or photo). */
export function MaterialViewer({
    material,
    page,
    onClose,
}: {
    material: ReviewMaterial | null;
    page: number;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={material !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {material && (
                <DialogContent
                    showCloseButton
                    // Focus would land on the page buttons and show a ring.
                    onOpenAutoFocus={(event) => event.preventDefault()}
                    className="flex h-[92dvh] max-w-[calc(100%-1rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-4xl"
                >
                    <ViewerBody
                        key={`${material.number}-${page}`}
                        material={material}
                        startPage={page}
                    />
                </DialogContent>
            )}
        </Dialog>
    );
}

function ViewerBody({
    material,
    startPage,
}: {
    material: ReviewMaterial;
    startPage: number;
}) {
    const [page, setPage] = useState(startPage);
    const [pageCount, setPageCount] = useState(material.pageCount);
    const [zoom, setZoom] = useState(1);
    const [width, setWidth] = useState(0);
    const areaRef = useRef<HTMLDivElement>(null);
    const isPdf = material.kind === 'pdf';

    useEffect(() => {
        const area = areaRef.current;

        if (!area) {
            return;
        }

        const observer = new ResizeObserver(([entry]) =>
            setWidth(Math.floor(entry.contentRect.width)),
        );
        observer.observe(area);

        return () => observer.disconnect();
    }, []);

    const zoomIndex = ZOOMS.indexOf(zoom);

    return (
        <>
            <header className="flex flex-wrap items-center gap-x-3 gap-y-2 border-b py-3 pr-14 pl-4">
                <div className="flex min-w-0 flex-1 flex-col">
                    <DialogTitle className="truncate text-sm font-semibold">
                        {material.name}
                    </DialogTitle>
                    <DialogDescription className="text-xs">
                        {isPdf
                            ? `Halaman ${page} dari ${pageCount}`
                            : 'Foto materi'}
                    </DialogDescription>
                </div>
                <div className="flex items-center gap-1">
                    {isPdf && (
                        <>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Halaman sebelumnya"
                                disabled={page <= 1}
                                onClick={() => setPage(page - 1)}
                            >
                                <ChevronLeft aria-hidden="true" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Halaman berikutnya"
                                disabled={page >= pageCount}
                                onClick={() => setPage(page + 1)}
                            >
                                <ChevronRight aria-hidden="true" />
                            </Button>
                        </>
                    )}
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Perkecil"
                        disabled={zoomIndex <= 0}
                        onClick={() => setZoom(ZOOMS[zoomIndex - 1])}
                    >
                        <ZoomOut aria-hidden="true" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Perbesar"
                        disabled={zoomIndex >= ZOOMS.length - 1}
                        onClick={() => setZoom(ZOOMS[zoomIndex + 1])}
                    >
                        <ZoomIn aria-hidden="true" />
                    </Button>
                    <Button variant="ghost" size="icon-sm" asChild>
                        <a
                            href={
                                isPdf
                                    ? `${material.url}#page=${page}`
                                    : material.url
                            }
                            target="_blank"
                            rel="noreferrer"
                            aria-label="Buka di tab baru"
                        >
                            <ExternalLink aria-hidden="true" />
                        </a>
                    </Button>
                </div>
            </header>
            <div
                ref={areaRef}
                className="min-h-0 flex-1 overflow-auto bg-muted/40 p-3 sm:p-5"
            >
                {isPdf ? (
                    width > 0 && (
                        <Suspense
                            fallback={
                                <div className="flex h-60 items-center justify-center">
                                    <Spinner />
                                </div>
                            }
                        >
                            <PdfPages
                                url={material.url}
                                page={page}
                                width={Math.min(width, 900) * zoom}
                                onLoad={setPageCount}
                            />
                        </Suspense>
                    )
                ) : (
                    <img
                        src={material.url}
                        alt={material.name}
                        className="mx-auto h-auto max-w-none rounded-md shadow-sm"
                        style={{ width: `${zoom * 100}%` }}
                    />
                )}
            </div>
        </>
    );
}
