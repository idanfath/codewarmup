import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { Document, Page, pdfjs } from 'react-pdf';

import { Spinner } from '@/components/ui/spinner';

// Must be set in the module that renders react-pdf (see its README).
pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

/** One PDF page, rendered with pdf.js. Loaded lazily: pdf.js is large. */
export default function PdfPages({
    url,
    page,
    width,
    onLoad,
}: {
    url: string;
    page: number;
    width: number;
    onLoad: (pageCount: number) => void;
}) {
    const loading = (
        <div className="flex h-60 items-center justify-center gap-2 text-sm text-muted-foreground">
            <Spinner />
            Memuat PDF…
        </div>
    );

    return (
        <Document
            file={url}
            onLoadSuccess={({ numPages }) => onLoad(numPages)}
            loading={loading}
            error={
                <p className="p-6 text-center text-sm text-muted-foreground">
                    PDF tidak bisa dibuka.
                </p>
            }
        >
            <Page
                pageNumber={page}
                width={width}
                loading={loading}
                renderTextLayer={false}
                renderAnnotationLayer={false}
                className="mx-auto shadow-sm"
            />
        </Document>
    );
}
