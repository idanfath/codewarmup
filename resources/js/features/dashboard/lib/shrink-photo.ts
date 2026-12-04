/** Longest side kept: text on a whiteboard or a book page stays readable. */
const MAX_SIDE = 2000;
const QUALITY = 0.85;
const SHRINKABLE = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * Scales a photo down to MAX_SIDE as JPEG before upload, so phone photos
 * fit the size limit and cost less mobile data. Files the browser cannot
 * decode (HEIC outside Safari) and photos that would not get smaller are
 * returned as they are.
 */
export async function shrinkPhoto(file: File): Promise<File> {
    if (!SHRINKABLE.includes(file.type)) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
        const scale = Math.min(
            1,
            MAX_SIDE / Math.max(bitmap.width, bitmap.height),
        );
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);

        const context = canvas.getContext('2d');

        if (!context) {
            return file;
        }

        // JPEG has no transparency; a white page is what a PNG scan expects.
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/jpeg', QUALITY),
        );

        if (!blob || blob.size >= file.size) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

        return new File([blob], name, {
            type: 'image/jpeg',
            lastModified: file.lastModified,
        });
    } catch {
        return file;
    }
}
