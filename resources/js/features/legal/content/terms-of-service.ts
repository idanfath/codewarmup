import { appName, legalContactEmail } from '../config';
import type { LegalDocumentContent } from '../types';

// Edit the text below. The page layout reads everything from this object.
export const termsOfService: LegalDocumentContent = {
    title: 'Syarat & Ketentuan',
    summary: `Dengan membuat akun atau memakai ${appName}, Anda menyetujui ketentuan berikut. Mohon baca dengan saksama.`,
    updatedAt: '2026-12-03',
    draft: true,
    sections: [
        {
            id: 'penerimaan',
            title: 'Penerimaan ketentuan',
            content: [
                `Ketentuan ini berlaku untuk semua pengguna ${appName}. Jika Anda tidak setuju, mohon untuk tidak memakai layanan ini.`,
            ],
        },
        {
            id: 'akun',
            title: 'Akun Anda',
            content: [
                {
                    list: [
                        'Anda bertanggung jawab menjaga kerahasiaan kata sandi akun Anda.',
                        'Data yang Anda berikan saat mendaftar harus benar dan terbaru.',
                        'Satu akun hanya untuk satu orang dan tidak boleh dipindahtangankan.',
                    ],
                },
            ],
        },
        {
            id: 'penggunaan',
            title: 'Penggunaan yang diizinkan',
            content: [
                'Anda setuju untuk tidak:',
                {
                    list: [
                        'Memakai layanan untuk kegiatan yang melanggar hukum.',
                        'Mencoba mengakses sistem atau akun lain tanpa izin.',
                        'Mengganggu, membebani, atau merusak layanan.',
                    ],
                },
            ],
        },
        {
            id: 'konten',
            title: 'Konten Anda',
            content: [
                'Konten yang Anda unggah tetap milik Anda. Anda memberi kami izin untuk menyimpan dan memprosesnya sebatas yang diperlukan untuk menjalankan layanan.',
            ],
        },
        {
            id: 'penangguhan',
            title: 'Penangguhan dan penghentian',
            content: [
                'Kami dapat menangguhkan atau menutup akun yang melanggar ketentuan ini. Anda dapat menghapus akun Anda kapan saja dari halaman pengaturan.',
            ],
        },
        {
            id: 'batasan',
            title: 'Batasan tanggung jawab',
            content: [
                'Layanan disediakan "sebagaimana adanya". Kami berusaha menjaga layanan tetap berjalan, tetapi tidak menjamin layanan selalu tersedia atau bebas dari kesalahan.',
            ],
        },
        {
            id: 'perubahan',
            title: 'Perubahan ketentuan',
            content: [
                'Kami dapat memperbarui ketentuan ini. Dengan tetap memakai layanan setelah perubahan, Anda dianggap menyetujui ketentuan yang baru.',
            ],
        },
        {
            id: 'kontak',
            title: 'Hubungi kami',
            content: [
                `Pertanyaan tentang ketentuan ini dapat dikirim ke ${legalContactEmail}.`,
            ],
        },
    ],
};
