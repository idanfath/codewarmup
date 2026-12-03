import { appName, legalContactEmail } from '../config';
import type { LegalDocumentContent } from '../types';

// Edit the text below. The page layout reads everything from this object.
export const privacyPolicy: LegalDocumentContent = {
    title: 'Kebijakan Privasi',
    summary: `Kebijakan ini menjelaskan data apa yang dikumpulkan ${appName}, untuk apa data itu dipakai, dan pilihan yang Anda miliki atas data tersebut.`,
    updatedAt: '2026-12-03',
    draft: true,
    sections: [
        {
            id: 'data-yang-dikumpulkan',
            title: 'Data yang kami kumpulkan',
            content: [
                'Kami hanya mengumpulkan data yang diperlukan agar layanan berjalan.',
                {
                    list: [
                        'Data akun: nama, alamat email, dan foto profil, termasuk yang Anda berikan lewat masuk dengan Google.',
                        'Konten yang Anda buat atau unggah saat memakai layanan.',
                        'Data teknis: alamat IP, jenis peramban, dan catatan aktivitas untuk keamanan.',
                    ],
                },
            ],
        },
        {
            id: 'penggunaan-data',
            title: 'Cara kami menggunakan data',
            content: [
                {
                    list: [
                        'Menyediakan, menjalankan, dan memperbaiki layanan.',
                        'Mengamankan akun dan mencegah penyalahgunaan.',
                        'Mengirim email penting, seperti verifikasi akun dan reset kata sandi.',
                    ],
                },
                'Kami tidak menjual data pribadi Anda.',
            ],
        },
        {
            id: 'pihak-ketiga',
            title: 'Berbagi data dengan pihak ketiga',
            content: [
                'Kami memakai penyedia layanan pihak ketiga, misalnya hosting, email, dan layanan masuk Google. Mereka hanya menerima data yang dibutuhkan untuk menjalankan tugasnya.',
            ],
        },
        {
            id: 'penyimpanan-keamanan',
            title: 'Penyimpanan dan keamanan',
            content: [
                'Data disimpan selama akun Anda aktif. Kata sandi disimpan dalam bentuk hash dan tidak dapat dibaca oleh siapa pun, termasuk kami.',
            ],
        },
        {
            id: 'hak-anda',
            title: 'Hak Anda',
            content: [
                {
                    list: [
                        'Melihat dan memperbarui data profil Anda di halaman pengaturan.',
                        'Menghapus akun beserta data yang terkait dengannya.',
                        'Meminta salinan data Anda dengan menghubungi kami.',
                    ],
                },
            ],
        },
        {
            id: 'cookie',
            title: 'Cookie',
            content: [
                'Kami memakai cookie yang diperlukan untuk menjaga sesi masuk dan keamanan formulir. Kami tidak memakai cookie iklan.',
            ],
        },
        {
            id: 'perubahan',
            title: 'Perubahan kebijakan',
            content: [
                'Jika kebijakan ini berubah, tanggal pembaruan di atas halaman ini ikut diperbarui. Untuk perubahan penting, kami akan memberi tahu Anda lewat email atau di dalam aplikasi.',
            ],
        },
        {
            id: 'kontak',
            title: 'Hubungi kami',
            content: [
                `Pertanyaan tentang kebijakan ini dapat dikirim ke ${legalContactEmail}.`,
            ],
        },
    ],
};
