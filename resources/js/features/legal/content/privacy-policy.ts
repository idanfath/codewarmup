import { appName } from '../config';
import type { LegalDocumentContent } from '../types';

// Edit the text below. The page layout reads everything from this object.
export const privacyPolicy: LegalDocumentContent = {
    title: 'Kebijakan Privasi',
    summary: `Data apa yang disimpan ${appName}, ke mana data itu dikirim, dan cara menghapusnya. Singkatnya: kami hanya menyimpan yang dibutuhkan untuk latihanmu, dan kamu bisa menghapus semuanya kapan saja.`,
    updatedAt: '2026-12-05',
    sections: [
        {
            id: 'data-yang-disimpan',
            title: 'Data yang kami simpan',
            content: [
                {
                    list: [
                        'Akun: nama, email, foto profil (opsional), dan password dalam bentuk hash. Kalau kamu masuk dengan Google, kami menerima nama, email, dan foto dari akun Google-mu.',
                        'Pengaturan: tema, bahasa default editor, dan zona waktu (diambil otomatis dari browser untuk menghitung streak harian).',
                        'Latihan: deskripsi soal yang kamu tulis, materi yang kamu unggah (PDF atau foto), soal yang dibuat, kode tiap submit beserta hasil test-nya, hint yang kamu buka, skor, review, dan isi chat dengan AI.',
                        'Data teknis: alamat IP dan catatan error, untuk keamanan dan memperbaiki masalah.',
                    ],
                },
                'Rekaman suara dari tombol mic tidak disimpan. Rekaman hanya dikirim untuk diubah menjadi teks, lalu dibuang.',
            ],
        },
        {
            id: 'penggunaan',
            title: 'Untuk apa data dipakai',
            content: [
                {
                    list: [
                        'Menyusun soal dari deskripsi dan materimu, termasuk memeriksa soal-soal sebelumnya supaya tidak ada soal kembar.',
                        'Menjalankan kodemu di sandbox dan menghitung skor.',
                        'Membuat review dan menjawab pertanyaanmu di chat.',
                        'Mengirim email penting: verifikasi akun dan reset password.',
                    ],
                },
                'Kami tidak menjual datamu, tidak memasang iklan, dan tidak memakai datamu untuk melatih model AI.',
            ],
        },
        {
            id: 'admin-moderasi',
            title: 'Yang bisa dilihat admin',
            content: [
                {
                    list: [
                        'Admin melihat angka pemakaian akunmu: jumlah soal, attempt, pertanyaan chat, token AI, dan perkiraan biayanya. Admin tidak melihat isi soal, kode, materi, atau chat-mu.',
                        'Pengecualian: bila AI tutor memberi peringatan atau menutup chat review karena penyalahgunaan, pesan pemicunya dan paling banyak 5 pesan sebelumnya disalin agar bisa ditinjau admin. Salinan ini dihapus otomatis setelah 90 hari, dan tetap ada walau soalnya kamu hapus.',
                        'Admin bisa mengubah nama, email, dan status verifikasi akunmu, memblokir, atau menghapus akun yang melanggar ketentuan.',
                    ],
                },
            ],
        },
        {
            id: 'pihak-ketiga',
            title: 'Layanan pihak ketiga',
            content: [
                `${appName} memakai beberapa layanan luar. Masing-masing hanya menerima data yang dibutuhkan untuk tugasnya:`,
                {
                    list: [
                        'Google Cloud Vertex AI (model Gemini): menerima deskripsi soal, isi materi, kodemu, riwayat submit, dan pesan chat untuk menyusun soal, hint, review, dan jawaban chat. Saat menyusun soal, Gemini bisa mencari di Google Search; kata kunci pencariannya dibuat dari deskripsi soalmu.',
                        'LlamaIndex LlamaParse: menerima file PDF atau foto materi untuk diubah menjadi teks. Kami meminta hasilnya tidak disimpan di cache mereka.',
                        'Groq (speech-to-text Whisper): menerima rekaman suara saat kamu memakai tombol mic.',
                        'Resend: menerima alamat email dan isi email verifikasi, reset password, atau notifikasi yang dikirim lewat email.',
                        'Pusher: meneruskan notifikasi ke browser-mu secara langsung (judul, isi, dan link notifikasi).',
                        'Cloudflare R2: menyimpan foto profil. File materi disimpan di server kami sendiri.',
                        'Google Sign-In: hanya bila kamu memilih masuk dengan Google. Untuk proses masuk itu, Google bertindak sebagai pengendali data sendiri.',
                    ],
                },
                'Menurut ketentuan layanan masing-masing, tidak ada satu pun dari penyedia di atas yang memakai data yang kami kirim untuk melatih model AI mereka.',
                'Kode yang kamu kirim dijalankan di sandbox milik kami sendiri, bukan di layanan pihak ketiga.',
            ],
        },
        {
            id: 'transfer-luar-negeri',
            title: 'Pengiriman data ke luar Indonesia',
            content: [
                'Layanan di atas memproses data di server luar Indonesia, sebagian besar di Amerika Serikat atau di lokasi global milik penyedianya. Sesuai Pasal 56 UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, berikut yang perlu kamu ketahui:',
                {
                    list: [
                        'Tujuan: data dikirim hanya untuk menjalankan fitur yang kamu pakai (AI, membaca materi, input suara, email, notifikasi, foto profil).',
                        'Perlindungan: semua pengiriman memakai koneksi terenkripsi (HTTPS/TLS). Setiap penyedia terikat perjanjian pemrosesan data dan ketentuan layanan yang melarang pemakaian data untuk melatih model mereka.',
                        'Risiko: data di luar negeri tunduk pada hukum negara tempat server berada, dan pengawasannya tidak sepenuhnya di tangan kami. Untuk mengurangi risiko itu, kami hanya mengirim data yang benar-benar dibutuhkan dan tidak pernah mengirim password-mu.',
                        'Hakmu tetap berlaku: kamu bisa menghapus data atau akunmu kapan saja, dan bertanya soal pengiriman ini lewat email di bawah.',
                    ],
                },
            ],
        },
        {
            id: 'penyimpanan-penghapusan',
            title: 'Berapa lama data disimpan',
            content: [
                'Data disimpan selama akunmu aktif.',
                {
                    list: [
                        'Menghapus soal juga menghapus semua attempt, kode submit, review, dan chat-nya. File materi ikut terhapus permanen bila tidak dipakai soal lain milikmu.',
                        'Menghapus akun di Pengaturan menghapus semua soal, attempt, review, dan file materimu, termasuk salinan moderasi.',
                    ],
                },
                'Penyedia layanan menyimpan salinan sementara di sistem mereka, terpisah dari kami:',
                {
                    list: [
                        'Google Vertex AI: cache otomatis paling lama 24 jam. Kata kunci pencarian Google Search disimpan paling lama 3 hari. Pesan yang terdeteksi melanggar kebijakan Google bisa disimpan sampai 90 hari untuk pemeriksaan penyalahgunaan.',
                        'Groq: tidak disimpan secara default; catatan untuk keandalan dan pencegahan penyalahgunaan paling lama 30 hari.',
                        'LlamaParse: file yang diunggah disimpan sementara untuk diproses; cache hasil dimatikan.',
                        'Resend: data email disimpan sekitar 30 hari, ditambah cadangan 7 hari.',
                    ],
                },
            ],
        },
        {
            id: 'pengguna-di-bawah-umur',
            title: 'Pengguna di bawah 18 tahun',
            content: [
                `${appName} juga dipakai pelajar SMK. Jika usiamu di bawah 18 tahun, pastikan orang tua atau walimu mengetahui dan menyetujui penggunaan aplikasi ini, sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.`,
            ],
        },
        {
            id: 'hak-kamu',
            title: 'Hak kamu',
            content: [
                {
                    list: [
                        'Melihat dan mengubah profil serta pengaturanmu di halaman Pengaturan.',
                        'Menghapus soal satu per satu, atau seluruh akun.',
                        'Meminta salinan datamu, atau bertanya soal datamu, lewat email di bawah.',
                    ],
                },
            ],
        },
        {
            id: 'cookie',
            title: 'Cookie',
            content: [
                'Kami hanya memakai cookie yang diperlukan: menjaga sesi masuk, fitur "Ingat saya", dan keamanan formulir. Tidak ada cookie iklan atau pelacak.',
            ],
        },
        {
            id: 'perubahan',
            title: 'Perubahan kebijakan',
            content: [
                'Kalau kebijakan ini berubah, tanggal di atas halaman ini ikut diperbarui. Untuk perubahan penting, kami memberi tahu lewat notifikasi di aplikasi.',
            ],
        },
    ],
};
