import { Plus } from 'lucide-react';

import { contactHref, sections } from '../config';

const faqs = [
    {
        q: 'Bahasa pemrograman apa saja yang didukung?',
        a: 'Python, C++, Java, JavaScript, C, dan Go. Kamu pilih bahasanya saat membuat soal, dan soal itu dikerjakan dalam bahasa tersebut. Bahasa default-nya bisa diatur di Pengaturan.',
    },
    {
        q: 'Apakah AI yang menilai kodeku?',
        a: 'Tidak. Kodemu dijalankan di runner sandbox terhadap 8–15 test case, dan skor dihitung dengan rumus tetap. AI hanya menyusun soal, memberi hint, dan menjelaskan hasilnya.',
    },
    {
        q: 'Materi seperti apa yang bisa kuupload?',
        a: 'PDF modul atau foto soal, dan itu opsional. Kamu juga bisa cukup menuliskan topiknya, atau mendiktekannya lewat tombol mic. Kalau deskripsimu kurang jelas, AI akan bertanya balik dulu.',
    },
    {
        q: 'Bagaimana skor dihitung?',
        a: 'Lolos semua test bernilai dasar 100. Tiap hint yang dibuka mengurangi 5, 10, lalu 15 poin, dan tiap submit gagal mengurangi 3 poin (maksimal 15). Kalau menyerah, nilai dasarnya 50 dikali proporsi test yang lolos. Jadi lolos selalu lebih tinggi daripada menyerah.',
    },
    {
        q: 'Kalau aku buntu di tengah soal?',
        a: 'Buka hint bertahap, yang tidak pernah langsung memberi solusi. Kamu juga bisa Menyerah; pembahasan dan review AI tetap terbuka, dan soalnya bisa diulang dari awal kapan saja.',
    },
    {
        q: 'Bisakah soal dan materiku dihapus?',
        a: 'Bisa. Menghapus soal ikut menghapus attempt, snapshot, dan review-nya. File materi dihapus permanen bila tidak dipakai soal lain. Menghapus akun menghapus semuanya.',
    },
];

export function Faq() {
    return (
        <section
            id={sections.faq}
            aria-labelledby="faq-title"
            className="scroll-mt-20 border-t bg-background"
        >
            <div className="mx-auto grid max-w-7xl gap-8 px-5 py-14 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)] lg:gap-16 lg:px-12 lg:py-24">
                <div className="flex flex-col gap-4">
                    <h2
                        id="faq-title"
                        className="font-heading text-3xl font-bold tracking-tight text-balance lg:text-[2.75rem] lg:leading-[1.1]"
                    >
                        Pertanyaan yang sering muncul.
                    </h2>
                    <p className="text-muted-foreground">
                        Belum terjawab?{' '}
                        <a
                            href={contactHref}
                            className="font-medium text-ember-text underline-offset-4 hover:underline"
                        >
                            Kirim email ke kami
                        </a>
                        .
                    </p>
                </div>

                <div className="border-t">
                    {faqs.map((item) => (
                        <details key={item.q} className="group border-b">
                            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-heading text-lg leading-snug font-semibold outline-none focus-visible:text-ember-text [&::-webkit-details-marker]:hidden">
                                {item.q}
                                <Plus
                                    aria-hidden="true"
                                    className="size-5 shrink-0 text-muted-foreground transition-transform duration-200 group-open:rotate-45"
                                />
                            </summary>
                            <p className="max-w-2xl pb-5 text-muted-foreground">
                                {item.a}
                            </p>
                        </details>
                    ))}
                </div>
            </div>
        </section>
    );
}
