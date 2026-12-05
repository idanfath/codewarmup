import { Skeleton } from '@/components/ui/skeleton';

/** Placeholder rows while a deferred prop loads. */
export function SectionSkeleton({ rows = 3 }: { rows?: number }) {
    return (
        <div
            className="flex flex-col gap-3"
            aria-busy="true"
            aria-label="Memuat"
        >
            {Array.from({ length: rows }, (_, index) => (
                <Skeleton key={index} className="h-10 w-full rounded-lg" />
            ))}
        </div>
    );
}
