import { appName } from '../config';
import type { LegalDocumentContent } from '../types';

// Edit the text below. The page layout reads everything from this object.
export const termsOfService: LegalDocumentContent = {
    title: 'Syarat & Ketentuan',
    summary: `Aturan main memakai ${appName}. Dengan membuat akun, kamu menyetujui ketentuan ini dan Kebijakan Privasi kami.`,
    updatedAt: '2026-12-05',
    sections: [
        {
            id: 'tentang-layanan',
            title: 'Tentang layanan',
            content: [
                `${appName} adalah aplikasi latihan coding: AI menyusun soal dari materimu, kodemu dijalankan di sandbox, lalu AI membahas hasilnya. ${appName} adalah prototype yang dibuat untuk IT Competition 2026, jadi fitur bisa berubah dan layanan bisa sesekali tidak tersedia.`,
            ],
        },
        {
            id: 'akun',
            title: 'Akun kamu',
            content: [
                {
                    list: [
                        'Isi data pendaftaran dengan benar, dan jaga kerahasiaan password-mu.',
                        'Satu akun untuk satu orang. Jangan meminjamkan atau menjual akun.',
                        'Jika usiamu di bawah 18 tahun, gunakan aplikasi ini dengan sepengetahuan dan persetujuan orang tua atau wali.',
                    ],
                },
            ],
        },
        {
            id: 'penggunaan-yang-dilarang',
            title: 'Yang tidak boleh dilakukan',
            content: [
                {
                    list: [
                        'Mengirim kode yang sengaja merusak, menyerang sandbox, menambang kripto, atau mengakses jaringan dan sistem lain.',
                        'Mengunggah materi yang bukan hakmu untuk dibagikan, atau yang melanggar hukum.',
                        'Membebani layanan dengan sengaja, misalnya lewat skrip otomatis atau permintaan massal.',
                        'Mencoba mengakses akun atau data pengguna lain.',
                        'Memakai chat review untuk hal di luar latihan, memancing AI keluar dari perannya, atau berkata kasar. AI bisa memberi peringatan lalu menutup chat; salinan pesan saat itu ditinjau admin (lihat Kebijakan Privasi).',
                    ],
                },
                'Akun yang melanggar dapat kami blokir atau hapus.',
            ],
        },
        {
            id: 'konten-kamu',
            title: 'Materi dan kode milikmu',
            content: [
                'Materi yang kamu unggah dan kode yang kamu tulis tetap milikmu. Kamu memberi kami izin untuk menyimpan dan memprosesnya, termasuk mengirimnya ke penyedia AI dan layanan lain yang disebut di Kebijakan Privasi, sebatas yang dibutuhkan untuk menjalankan fitur latihan.',
            ],
        },
        {
            id: 'ai-dan-penilaian',
            title: 'Tentang AI dan penilaian',
            content: [
                {
                    list: [
                        'Soal, hint, pembahasan, dan jawaban chat dibuat oleh AI dan bisa saja keliru. Gunakan sebagai bahan latihan, bukan rujukan resmi.',
                        'Lolos atau tidaknya kodemu ditentukan oleh runner yang menjalankan test case, dan skor dihitung dengan rumus tetap, bukan oleh AI.',
                        'Skor di aplikasi ini hanya untuk latihan pribadi dan bukan nilai akademik.',
                    ],
                },
            ],
        },
        {
            id: 'tanpa-jaminan',
            title: 'Tanpa jaminan',
            content: [
                `${appName} disediakan apa adanya. Kami berusaha menjaga layanan tetap berjalan dan datamu aman, tetapi tidak menjamin layanan selalu tersedia atau bebas kesalahan, dan tidak bertanggung jawab atas kerugian yang timbul dari penggunaannya.`,
            ],
        },
        {
            id: 'mengakhiri',
            title: 'Berhenti memakai layanan',
            content: [
                'Kamu bisa menghapus akun kapan saja di halaman Pengaturan. Data yang terhapus tidak bisa dipulihkan.',
            ],
        },
        {
            id: 'perubahan',
            title: 'Perubahan ketentuan',
            content: [
                'Ketentuan ini bisa diperbarui. Tanggal di atas halaman ini menunjukkan perubahan terakhir. Tetap memakai layanan setelah perubahan berarti kamu menyetujui versi terbaru.',
            ],
        },
    ],
};
