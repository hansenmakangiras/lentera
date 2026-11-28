<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MaterialType;
use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\FinalExam;
use App\Models\FinalExamQuestion;
use App\Models\LearningMaterial;
use App\Models\MaterialIllustration;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\User;
use Illuminate\Database\Seeder;

final class BstCourseMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $program = TrainingProgram::query()->where('code', 'BST')->firstOrFail();
        $dosenPst = User::query()->where('email', 'dosen.pst@lentera.poltekpelbarombong.ac.id')->first();
        $dosenFpff = User::query()->where('email', 'dosen.fpff@lentera.poltekpelbarombong.ac.id')->first();
        $dosenMedis = User::query()->where('email', 'dosen.medis@lentera.poltekpelbarombong.ac.id')->first();

        $course = Course::query()->updateOrCreate(
            ['code' => 'BST-01'],
            [
                'training_program_id' => $program->id,
                'title' => 'Keselamatan Dasar bagi Pelaut (Basic Safety Training / BST)',
                'stcw_competence_code' => 'STCW A-VI/1 (Tabel A-VI/1-1 s.d. A-VI/1-4) & Amandemen MSC.560(108)',
                'imo_model_course_ref' => 'IMO Model Course 1.19 (PST), 1.20 (FPFF), 1.13 (EFA), 1.21 (PSSR)',
                'jp' => 72,
                'passing_grade' => 70.00,
                'bobot_teori_kuis' => 30,
                'bobot_praktik' => 30,
                'bobot_ujian_akhir' => 40,
                'description' => 'Mata pelajaran inti DKP BST Poltekpel Barombong mencakup 6 Bab: Personal Survival Techniques (PST), Fire Prevention & Fire Fighting (FPFF), Elementary First Aid (EFA), Personal Safety & Social Responsibilities (PSSR), Pencegahan Kekerasan/Pelecehan Seksual Maritim (STCW MSC.560(108)), dan Dokumen Hak Kepelautan MLC 2006.',
            ]
        );

        if ($dosenPst !== null && $dosenFpff !== null && $dosenMedis !== null) {
            $course->lecturers()->syncWithoutDetaching([$dosenPst->id, $dosenFpff->id, $dosenMedis->id]);
        }

        $curriculum = [
            [
                'code' => 'BAB-I',
                'title' => 'Bab I: Teknik Bertahan Hidup di Laut (Personal Survival Techniques / PST)',
                'sort_order' => 1,
                'sub_topics' => [
                    [
                        'code' => '1.1',
                        'title' => 'Keadaan Darurat di Kapal dan Tindakan Penyelamatan Diri',
                        'sort_order' => 1,
                        'has_mandatory_practice' => false,
                        'summary' => 'Identifikasi jenis bahaya darurat di kapal (tubrukan, kandas, kebakaran, kebocoran) dan prosedur alarm isyarat darurat 7 tiupan pendek disusul 1 tiupan panjang.',
                        'materials' => [
                            [
                                'title' => 'Organisasi Tanggap Darurat dan Sijil Bahaya Kapal',
                                'type' => MaterialType::Teori,
                                'content' => "Dalam pelayaran niaga modern, keselamatan kapal dan seluruh awak bergantung pada kesiapan menghadapi keadaan darurat. Berdasarkan Konvensi Internasional SOLAS 1974 Bab III dan STCW 1978 amandemen, setiap kapal wajib memiliki Muster List (Sijil Keadaan Darurat) yang merinci tugas khusus setiap pelaut saat alarm berbunyi.\n\nJenis-jenis keadaan darurat utama di laut meliputi:\n1. Kebakaran dan Ledakan di ruang muat, akomodasi, atau kamar mesin.\n2. Tubrukan (Collision) antar kapal atau dermaga.\n3. Kandas (Stranding / Grounding) di perairan dangkal atau karang.\n4. Kebocoran dan Kerusakan Lambung (Flooding) yang mengancam stabilitas kapal.\n5. Orang Jatuh ke Laut (Man Overboard / MOB).\n6. Perintah Meninggalkan Kapal (Abandon Ship Order) yang hanya boleh diberikan secara sah oleh Nakhoda.\n\nSaat isyarat darurat berbunyi, seluruh awak kapal wajib berkumpul di Muster Station dalam tempo kurang dari 2 menit dengan mengenakan pakaian hangat dan Lifejacket yang terpasang sempurna.",
                                'illustrations' => [
                                    ['file' => 'materials/bab1_pst/sub1_1_keadaan_darurat/sub1_1_keadaan_darurat_img01.jpg', 'caption' => 'Gambar 1.1: Denah Jalur Evakuasi dan Lokasi Muster Station di Atas Kapal Niaga'],
                                    ['file' => 'materials/bab1_pst/sub1_1_keadaan_darurat/sub1_1_keadaan_darurat_img02.jpg', 'caption' => 'Gambar 1.2: Isyarat Bunyi Suling dan Alarm Kebakaran / Bahaya Umum Sesuai SOLAS'],
                                    ['file' => 'materials/bab1_pst/sub1_1_keadaan_darurat/sub1_1_keadaan_darurat_img03.jpg', 'caption' => 'Gambar 1.3: Pengenalan Stasiun Sekoci (Lifeboat Station) dan Penomoran Jalur Evakuasi'],
                                    ['file' => 'materials/bab1_pst/sub1_1_keadaan_darurat/sub1_1_keadaan_darurat_img04.jpg', 'caption' => 'Gambar 1.4: Simulasi Tanggap Darurat Awak Kapal Berkumpul di Dek Evakuasi'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '1.2',
                        'title' => 'Peralatan Keselamatan Diri (Life-Saving Appliances / LSA)',
                        'sort_order' => 2,
                        'has_mandatory_practice' => true,
                        'summary' => 'Pengenalan dan cara penggunaan Lifejacket standar SOLAS, Pelampung Penolong (Lifebuoy), Pakaian Selam Termal (Immersion Suit), dan Thermal Protective Aid (TPA).',
                        'materials' => [
                            [
                                'title' => 'Spesifikasi dan Prosedur Pemakaian Peralatan LSA Perorangan',
                                'type' => MaterialType::Praktik,
                                'content' => "Peralatan keselamatan diri (Life-Saving Appliances) dirancang khusus untuk mempertahankan daya apung serta melindungi tubuh pelaut dari hipotermia di perairan dingin.\n\n1. Pelampung Penolong (Lifebuoy): Memiliki massa minimal 2.5 kg, dilengkapi tali penolong sepanjang 30 meter, pita retro-reflektif, serta lampu otomatis menyala dan sinyal asap apung.\n2. Rompi Penolong (Lifejacket): Mampu membalikkan tubuh orang pingsan menghadap ke atas dalam waktu 5 detik di air, dilengkapi peluit tanpa bola dan lampu baterai air laut tahan 8 jam.\n3. Immersion Suit: Pakaian tahan air berbahan neoprena yang menutupi seluruh tubuh kecuali wajah, melindungi suhu inti tubuh dari penurunan lebih dari 2°C setelah 6 jam terendam di air es 0°C - 2°C.\n4. Thermal Protective Aid (TPA): Selimut pelindung panas tubuh tahan air untuk mencegah kehilangan panas radiatif dan konvektif di dalam sekoci/rakit penolong.",
                                'practice_instructions' => "PETUNJUK PRAKTIK LAPANGAN (KOLAM LATIH POLTEKPEL BAROMBONG):\n1. Taruna wajib mengenakan pakaian renang/kerja dan mengenakan Immersion Suit atau Lifejacket standar SOLAS dalam waktu maksimal 60 detik.\n2. Lakukan lompatan vertikal ke air (Kolam Latih) dari ketinggian 3 meter dengan posisi: satu tangan membekap hidung dan mulut, tangan lain menahan bantalan lifejacket di dada, kaki lurus menyilang rapat.\n3. Terapkan formasi HELP (Heat Escape Lessening Posture) secara mandiri dan formasi HUDDLE secara berkelompok.\n4. Dokumentasikan foto/video praktik dan unggah bukti pelaksanaan dalam bentuk PDF/JPG dengan melampirkan lembar pengesahan instruktur.",
                                'illustrations' => [
                                    ['file' => 'materials/bab1_pst/sub1_2_peralatan_keselamatan_diri/sub1_2_peralatan_keselamatan_diri_img01.png', 'caption' => 'Gambar 1.5: Rompi Penolong Standar SOLAS Dilengkapi Lampu dan Peluit'],
                                    ['file' => 'materials/bab1_pst/sub1_2_peralatan_keselamatan_diri/sub1_2_peralatan_keselamatan_diri_img02.png', 'caption' => 'Gambar 1.6: Pakaian Selam Keselamatan (Immersion Suit) Tahan Hipotermia'],
                                    ['file' => 'materials/bab1_pst/sub1_2_peralatan_keselamatan_diri/sub1_2_peralatan_keselamatan_diri_img03.png', 'caption' => 'Gambar 1.7: Posisi Terjun yang Benar Memegang Lifejacket dari Ketinggian Dek'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '1.3',
                        'title' => 'Pengenalan dan Perlengkapan Sekoci serta Rakit Penolong (Inflatable Liferaft)',
                        'sort_order' => 3,
                        'has_mandatory_practice' => true,
                        'summary' => 'Konstruksi sekoci penolong (Lifeboat), rakit penolong kembung (ILR), hydrostatic release unit (HRU), perlengkapan piroteknik maritim, dan jatah makanan darurat.',
                        'materials' => [
                            [
                                'title' => 'Komponen Peralatan Survival Craft Sesuai LSA Code',
                                'type' => MaterialType::Praktik,
                                'content' => "Survival craft (Sekoci dan Rakit Penolong) merupakan benteng pertahanan terakhir awak kapal saat kapal tenggelam.\n\nPerlengkapan wajib di dalam Inflatable Liferaft (ILR) meliputi:\n- Hydrostatic Release Unit (HRU): Melepas ILR secara otomatis saat kapal tenggelam pada kedalaman 1,5 hingga 4 meter.\n- Piroteknik Maritim: 4 Rocket Parachute Flares (mencapai ketinggian 300m, terang 30.000 candela selama 40 detik), 6 Hand Flares merah menyala 15.000 candela selama 1 menit, dan 2 Buoyant Smoke Signals berwarna oranye selama 3 menit.\n- Jatah Makanan Darurat (Survival Rations): Biskuit padat bernutrisi 10.000 kJ per orang dan air minum kaleng 1,5 liter per orang.\n- Alat Bantu Komunikasi: Radar Transponder (SART) dan Emergency Position Indicating Radio Beacon (EPIRB 406 MHz).\n- Perlengkapan Medis: Kotak P3K maritim, tablet anti mabuk laut, kantong mabuk, daylight signalling mirror, dan sea anchor (jangkar apung).",
                                'practice_instructions' => "PRAKTIK SIMULASI PENGOPERASIAN ILR & PIROTEKNIK:\n1. Praktikkan pemasangan dan pemeriksaan tanggal kadaluarsa HRU pada tabung kontainer ILR.\n2. Simulasikan penarikan painter line dan pengembangan rakit tiup di kolam latih.\n3. Praktikkan cara menyalakan Red Hand Flare dan Orange Smoke Signal secara aman menghadap searah angin (downwind).\n4. Unggah laporan praktik berformat PDF yang memuat foto verifikasi demonstrasi keselamatan.",
                                'illustrations' => [
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img01.png', 'caption' => 'Gambar 1.8: Tabung Rakit Penolong Kembung (Inflatable Liferaft / ILR)'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img02.png', 'caption' => 'Gambar 1.9: Mekanisme Kerja Hydrostatic Release Unit (HRU) SOLAS'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img03.png', 'caption' => 'Gambar 1.10: Tata Cara Pengembangan Rakit Penolong Otomatis di Permukaan Air'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img04.png', 'caption' => 'Gambar 1.11: Tenda Pelindung dan Perlengkapan Interior Liferaft'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img05.png', 'caption' => 'Gambar 1.12: Piroteknik Maritim: Parachute Flare, Hand Flare, dan Smoke Signal'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img06.png', 'caption' => 'Gambar 1.13: Cara Menyalakan Red Hand Flare Menghadap Bawah Angin'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img07.png', 'caption' => 'Gambar 1.14: Penggunaan Cermin Isyarat Siang Hari (Daylight Signalling Mirror)'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img08.jpg', 'caption' => 'Gambar 1.15: Ransum Makanan Darurat dan Kantong Air Minum Kaleng'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img09.jpg', 'caption' => 'Gambar 1.16: Jangkar Apung (Sea Anchor) untuk Menstabilkan Haluan Liferaft'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img10.jpg', 'caption' => 'Gambar 1.17: Perlengkapan First Aid Kit Maritim di Dalam Sekoci'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img11.jpg', 'caption' => 'Gambar 1.18: Pemasangan Tali Penarik Painter Line dan Pelepasan Ikatan Cepat'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img12.jpg', 'caption' => 'Gambar 1.19: Radar Transponder (SART 9 GHz) untuk Penuntun Radar Penyelamat'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img13.png', 'caption' => 'Gambar 1.20: Radio VHF Dua Arah Dua Saluran Kedap Air GMDSS'],
                                    ['file' => 'materials/bab1_pst/sub1_3_perlengkapan_sekoci/sub1_3_perlengkapan_sekoci_img14.png', 'caption' => 'Gambar 1.21: EPIRB Satelit COSPAS-SARSAT 406 MHz Penanda Lokasi Darurat'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '1.4',
                        'title' => 'Teknik dan Tata Cara Bertahan Hidup di Laut (Survival at Sea)',
                        'sort_order' => 4,
                        'has_mandatory_practice' => true,
                        'summary' => 'Prosedur boarding sekoci, menegakkan rakit penolong terbalik (righting capsized liferaft), formasi kelompok di air, pencegahan dehidrasi dan hipotermia, serta evakuasi helikopter SAR.',
                        'materials' => [
                            [
                                'title' => 'Panduan Komprehensif Survival di Air dan Evakuasi Helikopter',
                                'type' => MaterialType::Praktik,
                                'content' => "Tahapan kritis dalam mempertahankan kelangsungan hidup di laut:\n\n1. Meninggalkan Kapal: Lompat hanya jika tangga sekoci rusak. Selalu melompat dengan kaki ke bawah, jangan pernah menyelam kepala dahulu.\n2. Di Permukaan Air: Segera menjauh minimal 100 meter dari kapal yang sedang tenggelam untuk menghindari efek hisapan hidrolik (suction effect).\n3. Menegakkan Rakit Terbalik: Dekati liferaft dari sisi tabung gas CO2, panjat tali pembalik (righting strap), letakkan kedua kaki pada dasar tabung gas, lalu condongkan berat badan ke belakang hingga rakit terbalik kembali ke posisi tegak.\n4. Menaiki Liferaft: Utamakan korban cidera terlebih dahulu. Naik dengan memanfaatkan tali pijakan (boarding ladder) dan tali pegangan internal.\n5. Disiplin Air dan Makanan: Jangan minum air laut dalam kondisi apa pun karena memicu gagal ginjal akut. Jangan minum air pada 24 jam pertama kecuali korban luka.\n6. Evakuasi Udara (Helicopter Winch Rescue): Jangan pernah menyentuh kawat helikopter sebelum kabel tersebut menyentuh air atau lambung kapal untuk membumikan muatan listrik statis.",
                                'practice_instructions' => "PRAKTIK EVALUASI SURVIVAL & RIGHTING LIFERAFT (KOLAM SURVIVAL POLTEKPEL BAROMBONG):\n1. Demonstrasikan pembalikan rakit penolong yang terbalik (capsized) di kolam latih secara mandiri.\n2. Terapkan formasi lingkaran rapat (Huddle Position) selama 10 menit di air tenang.\n3. Praktikkan teknik naik ke atas sekoci/rakit dengan boarding ladder saat mengenakan rompi penolong basah.\n4. Simulasikan pengangkatan tali tandu penolong (helicopter rescue sling).\n5. Buat resume laporan praktik dan unggah dokumen bukti verifikasi lulus uji dari dosen instruktur.",
                                'illustrations' => [
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img01.jpg', 'caption' => 'Gambar 1.22: Prosedur Evakuasi dan Melompat Menjauhi Lambung Kapal'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img02.jpg', 'caption' => 'Gambar 1.23: Menjauh dari Bahaya Efek Hisapan Kapal yang Sedang Tenggelam'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img03.jpg', 'caption' => 'Gambar 1.24: Posisi Mengapung Sendiri HELP (Heat Escape Lessening Posture)'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img04.jpg', 'caption' => 'Gambar 1.25: Formasi Rapat HUDDLE untuk Mempertahankan Suhu Hangat Berkelompok'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img05.jpg', 'caption' => 'Gambar 1.26: Pendekatan Menuju Rakit Penolong yang Terbalik di Permukaan Air'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img06.jpg', 'caption' => 'Gambar 1.27: Memanjat Righting Strap dan Meletakkan Kaki di Tabung Gas CO2'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img07.jpg', 'caption' => 'Gambar 1.28: Menarik Tali Penegak Rakit Memanfaatkan Beban Gravitasi Tubuh'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img08.jpg', 'caption' => 'Gambar 1.29: Rakit Penolong Berhasil Ditegakkan Kembali ke Posisi Normal'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img09.jpg', 'caption' => 'Gambar 1.30: Teknik Menaiki Liferaft Menggunakan Tangga Boarding Ladder'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img10.jpg', 'caption' => 'Gambar 1.31: Menolong Korban Cidera atau Tidak Sadarkan Diri Masuk ke Liferaft'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img11.png', 'caption' => 'Gambar 1.32: Tindakan Pertama di Dalam Rakit: Mengeluarkan Air dan Membuka Ventilasi'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img12.png', 'caption' => 'Gambar 1.33: Penataan Tempat Duduk dan Penugasan Jaga Pengamatan (Lookout)'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img13.png', 'caption' => 'Gambar 1.34: Pengaturan Ransum Air Minum Darurat Menggunakan Gelas Ukur'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img14.png', 'caption' => 'Gambar 1.35: Bahaya Mengonsumsi Air Laut dan Alkohol Saat Bertahan Hidup'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img15.png', 'caption' => 'Gambar 1.36: Penanganan Gejala Hipotermia dan Frostbite Menggunakan TPA'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img16.png', 'caption' => 'Gambar 1.37: Mempertahankan Semangat Moral Hidup (Will to Survive) Awak Kapal'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img17.png', 'caption' => 'Gambar 1.38: Komunikasi Isyarat dengan Pesawat Udara dan Kapal Penolong SAR'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img18.png', 'caption' => 'Gambar 1.39: Prosedur Pengangkatan Korban Menggunakan Rescue Sling Helikopter'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img19.jpg', 'caption' => 'Gambar 1.40: Menghindari Bahaya Sengatan Listrik Statis Kabel Hoist Helikopter'],
                                    ['file' => 'materials/bab1_pst/sub1_4_bertahan_hidup_di_laut/sub1_4_bertahan_hidup_di_laut_img20.png', 'caption' => 'Gambar 1.41: Simulasi Lengkap Penyelamatan Selamat Tim Taruna di Pantai Barombong'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'BAB-II',
                'title' => 'Bab II: Pencegahan dan Pemadaman Kebakaran (Fire Prevention & Fire Fighting / FPFF)',
                'sort_order' => 2,
                'sub_topics' => [
                    [
                        'code' => '2.1',
                        'title' => 'Meminimalkan Risiko Kebakaran di Lingkungan Kapal',
                        'sort_order' => 1,
                        'has_mandatory_practice' => false,
                        'summary' => 'Segitiga api, klasifikasi kebakaran kelas A, B, C, D, F/K, sumber penyalaan di kamar mesin dan dek muatan, serta good housekeeping.',
                        'materials' => [
                            [
                                'title' => 'Teori Segitiga Api dan Bahaya Kebakaran Maritim',
                                'type' => MaterialType::Teori,
                                'content' => "Kebakaran di atas kapal merupakan bencana paling ditakuti karena kapal adalah lingkungan terisolasi di tengah samudra.\n\nPrinsip dasar terjadinya api digambarkan melalui Bidang Empat Api (Fire Tetrahedron):\n1. Bahan Bakar (Fuel): Material padat, cairan minyak, gas mudah terbakar.\n2. Oksigen (Oxygen): Kandungan O2 di udara normal sekitar 21% (api padam bila O2 di bawah 15%).\n3. Panas (Heat): Suhu penyalaan dari percikan las, gesekan mekanis, korsleting listrik, atau puntung rokok.\n4. Reaksi Rantai Kimia (Chemical Chain Reaction): Pembakaran berulang tak terputus.\n\nKlasifikasi Kebakaran Berdasarkan Standar Maritim Internasional:\n- Kelas A: Kebakaran bahan padat mudah terbakar (kayu, kain, kertas, plastik) meninggalkan arang.\n- Kelas B: Kebakaran bahan cair mudah menyala (bensin, solar, minyak lumas, tiner, cat).\n- Kelas C: Kebakaran melibatkan gas bertekanan (LPG, LNG, asetilen).\n- Kelas D: Kebakaran logam reaktif (magnesium, titanium, natrium).\n- Kelas E/Listrik: Kebakaran pada panel, instalasi, generator, dan kabel bertegangan.\n- Kelas F/K: Kebakaran minyak goreng dan lemak dapur kapal.",
                                'illustrations' => [
                                    ['file' => 'materials/bab2_fpff/sub2_1_meminimalkan_risiko_kebakaran/sub2_1_meminimalkan_risiko_kebakaran_img01.jpg', 'caption' => 'Gambar 2.1: Teori Segitiga Api dan Bidang Empat Api (Fire Tetrahedron)'],
                                    ['file' => 'materials/bab2_fpff/sub2_1_meminimalkan_risiko_kebakaran/sub2_1_meminimalkan_risiko_kebakaran_img02.png', 'caption' => 'Gambar 2.2: Piktogram Klasifikasi Kebakaran Kelas A, B, C, D, dan Listrik'],
                                    ['file' => 'materials/bab2_fpff/sub2_1_meminimalkan_risiko_kebakaran/sub2_1_meminimalkan_risiko_kebakaran_img03.jpg', 'caption' => 'Gambar 2.3: Potensi Bahaya Kebakaran di Sekitar Tangki Bahan Bakar dan Pipa Minyak'],
                                    ['file' => 'materials/bab2_fpff/sub2_1_meminimalkan_risiko_kebakaran/sub2_1_meminimalkan_risiko_kebakaran_img04.jpg', 'caption' => 'Gambar 2.4: Penerapan Housekeeping dan Prosedur Hot Work Permit Pengelasan di Kapal'],
                                    ['file' => 'materials/bab2_fpff/sub2_1_meminimalkan_risiko_kebakaran/sub2_1_meminimalkan_risiko_kebakaran_img05.jpg', 'caption' => 'Gambar 2.5: Sistem Penyimpanan Silinder Gas Bertekanan di Area Ventilasi Terbuka'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '2.2',
                        'title' => 'Kesiapan dan Respons Menghadapi Kebakaran di Kapal',
                        'sort_order' => 2,
                        'has_mandatory_practice' => true,
                        'summary' => 'Sistem alarm deteksi asap/panas, pemakaian SCBA (Self-Contained Breathing Apparatus), pakaian pemadam (Fireman Outfit), dan formasi regu pemadam.',
                        'materials' => [
                            [
                                'title' => 'Organisasi Regu Pemadam Kebakaran dan Perlengkapan APD',
                                'type' => MaterialType::Praktik,
                                'content' => "Saat alarm kebakaran terus-menerus berbunyi, regu pemadam kebakaran kapal (Fire Party) segera bergerak:\n- Komandan Regu (Leader) mengoordinasikan taktik dan komunikasi radio.\n- Nozzleman dan Back-up Nozzleman bergerak memadamkan titik api.\n- Boundary Cooling Team mendinginkan sekat dan geladak sekeliling ruang terbakar.\n- Support / SCBA Attendant memantau tekanan udara tabung dan waktu kerja tim di dalam ruangan berasap.\n\nPerlengkapan Fireman's Outfit terdiri dari:\n- Pakaian pelindung tahan panas, celana tebal kedap air, sarung tangan pemadam, helm keselamatan berpelindung wajah, dan sepatu tahan arus listrik.\n- SCBA (Self-Contained Breathing Apparatus): Tabung udara tekan 200–300 bar berdurasi 30–45 menit dengan peluit peringatan sisa udara rendah pada tekanan 50 bar.\n- Tali penyelamat tahan api (Fireproof Lifeline) dengan kode tarikan isyarat O-A-T-S.",
                                'practice_instructions' => "PRAKTIK SIMULATOR FIRE GROUND & SMOKE CHAMBER:\n1. Lakukan pemeriksaan visual tabung SCBA, tes kebocoran masker (facepiece negative pressure test), dan verifikasi alarm peluit sisa udara 50 bar.\n2. Kenakan lengkap Fireman Outfit dan SCBA dalam waktu maksimal 3 menit.\n3. Masuki Smoke Chamber (ruang berasap pekat berlabirin) berpasangan (Buddy System), lakukan pencarian korban (Search & Rescue) dengan meraba dinding menggunakan punggung tangan.\n4. Evakuasi korban dummy keluar dari ruang berasap dan laporkan durasi serta sisa tekanan tabung.\n5. Unggah berkas laporan praktik berformat PDF beserta dokumentasi evaluasi instruktur.",
                                'illustrations' => [
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img01.jpg', 'caption' => 'Gambar 2.6: Panel Indikator Detektor Asap dan Panas di Anjungan Kapal'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img02.jpg', 'caption' => 'Gambar 2.7: Komponen Lengkap Fireman\'s Outfit Sesuai SOLAS Bab II-2'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img03.jpg', 'caption' => 'Gambar 2.8: Pemasangan Masker dan Silinder Udara Tekan SCBA 300 Bar'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img04.jpg', 'caption' => 'Gambar 2.9: Pengujian Tekanan Positif dan Alarm Peringatan Sisa Udara SCBA'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img05.jpg', 'caption' => 'Gambar 2.10: Formasi Regu Pemadam (Nozzleman, Back-Up, dan Boundary Cooling)'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img06.jpg', 'caption' => 'Gambar 2.11: Prosedur Buddy System Memasuki Kompartemen Berasap Tebal'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img07.png', 'caption' => 'Gambar 2.12: Pemanfaatan Thermal Imaging Camera (TIC) Menemukan Titik Api'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img08.jpg', 'caption' => 'Gambar 2.13: Teknik Meraba Sekat Kapal Menggunakan Punggung Tangan Terbuka'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img09.jpg', 'caption' => 'Gambar 2.14: Komunikasi Tali Isyarat Tahan Api Antara Regu Masuk dan Pos Luar'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img10.jpg', 'caption' => 'Gambar 2.15: Teknik Membuka Pintu Ruangan Terbakar Perlahan Mencegah Backdraft'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img11.jpg', 'caption' => 'Gambar 2.16: Evakuasi dan Pengangkatan Korban Tak Sadar dari Ruang Berasap'],
                                    ['file' => 'materials/bab2_fpff/sub2_2_kesiapan_respons_kebakaran/sub2_2_kesiapan_respons_kebakaran_img12.jpg', 'caption' => 'Gambar 2.17: Dekontaminasi dan Pemeriksaan Fisik Anggota Regu Pemadam Pasca Operasi'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '2.3',
                        'title' => 'Pemadaman Api dan Perlengkapan Pemadam Kebakaran Kapal',
                        'sort_order' => 3,
                        'has_mandatory_practice' => true,
                        'summary' => 'APAR Portable (Dry Chemical Powder, CO2, Foam), hidran kapal, sistem instalasi tetap kamar mesin (Fixed CO2 System), dan teknik pemadaman kabut air (spray/fog).',
                        'materials' => [
                            [
                                'title' => 'Pengoperasian Media Pemadam Api Portabel dan Sistem Tetap',
                                'type' => MaterialType::Praktik,
                                'content' => "Metode Pemadaman Kebakaran:\n1. Pendinginan (Cooling): Menurunkan suhu bahan bakar di bawah titik nyala (menggunakan air/water fog).\n2. Pembatasan Oksigen (Smothering): Mengisolasi suplai O2 (menggunakan busa/foam, selimut api/fire blanket, atau CO2).\n3. Pemisahan Bahan Bakar (Starvation): Menutup kran pipa minyak atau memindahkan bahan mudah terbakar.\n4. Pemutusan Rantai Reaksi (Inhibition): Menghentikan reaksi radikal bebas (Dry Chemical Powder).\n\nPenggunaan APAR menggunakan prinsip PASS (Pull pin, Aim nozzle, Squeeze handle, Sweep side to side).\n\nSistem Instalasi Pemadam Tetap (Fixed CO2 Total Flooding System) di kamar mesin memerlukan prosedur ketat:\n- Pastikan seluruh awak telah dievakuasi keluar dari kamar mesin.\n- Hentikan mesin induk, blower ventilasi, dan tutup seluruh damper kedap udara.\n- Buka kotak aktivasi pelepasan gas CO2 dan tarik tuas pelatuk.",
                                'practice_instructions' => "PRAKTIK PEMADAMAN NYATA DI FIRE GROUND POLTEKPEL BAROMBONG:\n1. Padamkan api kebakaran cairan solar (Kelas B) pada bak uji coba menggunakan APAR Dry Chemical Powder 9 kg dengan teknik menyapu dari pangkal api.\n2. Padamkan kebakaran minyak menggunakan APAR Busa Mekanik (Foam AFFF) dengan teknik membenturkan aliran busa ke dinding bak api (bouncing technique).\n3. Gelar selang pemadam hidran 2.5 inci, pasang nozzle multifungsi (jet/spray), dan demonstrasikan teknik tirai kabut pelindung (protective water wall).\n4. Unggah foto pelaksanaan praktik dan lembar penilaian dosen instruktur.",
                                'illustrations' => [
                                    ['file' => 'materials/bab2_fpff/sub2_3_pemadaman_dan_perlengkapan/sub2_3_pemadaman_dan_perlengkapan_img01.jpg', 'caption' => 'Gambar 2.18: Berbagai Jenis Alat Pemadam Api Ringan (APAR) Portabel di Kapal'],
                                    ['file' => 'materials/bab2_fpff/sub2_3_pemadaman_dan_perlengkapan/sub2_3_pemadaman_dan_perlengkapan_img02.jpg', 'caption' => 'Gambar 2.19: Prosedur Penggunaan APAR Berdasarkan Prinsip PASS'],
                                    ['file' => 'materials/bab2_fpff/sub2_3_pemadaman_dan_perlengkapan/sub2_3_pemadaman_dan_perlengkapan_img03.jpg', 'caption' => 'Gambar 2.20: Penggelaran Selang Hidran dan Pengaturan Pancaran Nozzle Jet/Spray'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'BAB-III',
                'title' => 'Bab III: Dasar Pertolongan Pertama pada Kecelakaan (Elementary First Aid / EFA)',
                'sort_order' => 3,
                'sub_topics' => [
                    [
                        'code' => '3.1',
                        'title' => 'Evaluasi Tanda Vital dan Penilaian Kondisi Korban Gawat Darurat',
                        'sort_order' => 1,
                        'has_mandatory_practice' => true,
                        'summary' => 'Penilaian awal DRSABCD, pemeriksaan kesadaran (AVPU scale), denyut nadi karotis, frekuensi pernapasan, dan RJP/CPR berkualitas tinggi.',
                        'materials' => [
                            [
                                'title' => 'Prosedur Resusitasi Jantung Paru (RJP / CPR) dan Bantuan Hidup Dasar',
                                'type' => MaterialType::Praktik,
                                'content' => "Langkah penanganan korban gawat darurat di laut:\n- Danger: Pastikan lingkungan aman dari gas beracun, sengatan listrik, atau api.\n- Response: Cek kesadaran dengan menepuk bahu dan memanggil tegas.\n- Send for help: Hubungi perwira jaga anjungan / dokter kapal.\n- Airway: Buka jalan napas dengan teknik Head Tilt - Chin Lift (atau Jaw Thrust bila dicurigai patah tulang leher).\n- Breathing: Periksa napas normal selama 10 detik (Look, Listen, Feel).\n- Circulation & CPR: Bila tidak bernapas, segera lakukan kompresi dada sedalam 5–6 cm dengan kecepatan 100–120 kali per menit, rasio 30 kompresi : 2 napas buatan.\n- Defibrillation: Gunakan Automated External Defibrillator (AED) segera setelah tersedia.",
                                'practice_instructions' => "PRAKTIK LAB MEDIS / P3K POLTEKPEL BAROMBONG:\n1. Lakukan simulasi RJP 5 siklus (30:2) pada manekin simulator CPR dengan kedalaman dan recoil kompresi yang akurat.\n2. Pasang bantalan elektroda AED dan ikuti instruksi suara perangkat hingga penghantaran kejut listrik (shock).\n3. Posisikan korban yang telah bernapas spontan ke Posisi Pemulihan (Recovery Position).\n4. Unggah laporan penilaian praktik dari instruktur medis.",
                                'illustrations' => [
                                    ['file' => 'materials/bab3_efa/sub3_1_evaluasi_tanda_vital/sub3_1_evaluasi_tanda_vital_img01.jpg', 'caption' => 'Gambar 3.1: Algoritma RJP Dewasa (Kompresi Dada 30:2 dan Pemasangan AED)'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '3.2',
                        'title' => 'Susunan dan Fungsi Tubuh Manusia serta Penanganan Cedera Bahari',
                        'sort_order' => 2,
                        'has_mandatory_practice' => true,
                        'summary' => 'Anatomi dasar sistem sirkulasi dan rangka, penanganan perdarahan masif (tourniquet), pembidaian patah tulang, luka bakar uap panas, dan gigitan biota laut beracun.',
                        'materials' => [
                            [
                                'title' => 'Teknik Balut Bidai, Kontrol Pendarahan, dan Triase Kapal',
                                'type' => MaterialType::Praktik,
                                'content' => "Tindakan penanganan cedera fisik spesifik di kapal:\n1. Pendarahan Arteri: Aliran darah merah terang memancar deras. Tekan langsung dengan kassa steril. Pasang Combat Application Tourniquet (CAT) pada ekstremitas bila pendarahan tidak berhenti, catat waktu pemasangan.\n2. Patah Tulang (Fraktur): Pasang bidai melewati dua sendi yang berdekatan dengan bagian tulang patah, jangan pernah mencoba meluruskan tulang yang mencuat keluar.\n3. Luka Bakar Uap / Logam Panas: Siram dengan air bersih mengalir bersuhu sejuk selama minimal 20 menit. Jangan mengoleskan pasta gigi atau mentega.\n4. Hipotermia: Ganti pakaian basah dengan selimut kering berlapis, hangatkan area inti dada dan leher, berikan minuman manis hangat jika korban sadar penuh.",
                                'practice_instructions' => "PRAKTIK BALUT BIDAI & KONTROL PENDARAHAN:\n1. Praktikkan pemasangan perban tekan (pressure bandage) dan torniket pada lengan/tungkai rekan simulasi.\n2. Praktikkan pemasangan spalk bidai kayu/kain pada cedera fraktur tulang lengan bawah dan fiksasi mitela segitiga.\n3. Praktikkan evakuasi korban menggunakan Tandu Neil Robertson (khusus lorong sempit kapal).\n4. Unggah foto dan laporan praktik bertanda tangan instruktur.",
                                'illustrations' => [
                                    ['file' => 'materials/bab3_efa/sub3_2_susunan_fungsi_tubuh/sub3_2_susunan_fungsi_tubuh_img01.png', 'caption' => 'Gambar 3.2: Sistem Sirkulasi Darah Manusia dan Titik Tekan Arteri Utama'],
                                    ['file' => 'materials/bab3_efa/sub3_2_susunan_fungsi_tubuh/sub3_2_susunan_fungsi_tubuh_img02.jpg', 'caption' => 'Gambar 3.3: Teknik Penekanan Langsung dan Pemasangan Torniket Arteri'],
                                    ['file' => 'materials/bab3_efa/sub3_2_susunan_fungsi_tubuh/sub3_2_susunan_fungsi_tubuh_img03.jpg', 'caption' => 'Gambar 3.4: Pemasangan Bidai Melewati Dua Sendi pada Kasus Fraktur'],
                                    ['file' => 'materials/bab3_efa/sub3_2_susunan_fungsi_tubuh/sub3_2_susunan_fungsi_tubuh_img04.png', 'caption' => 'Gambar 3.5: Evakuasi Pasien Menggunakan Tandu Neil Robertson di Tangga Kapal'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'BAB-IV',
                'title' => 'Bab IV: Keselamatan Diri dan Tanggung Jawab Sosial (Personal Safety & Social Responsibilities / PSSR)',
                'sort_order' => 4,
                'sub_topics' => [
                    [
                        'code' => '4.1',
                        'title' => 'Kepatuhan terhadap Prosedur Darurat dan Keselamatan Kerja di Kapal',
                        'sort_order' => 1,
                        'has_mandatory_practice' => false,
                        'summary' => 'Kepatuhan terhadap ISM Code, budaya keselamatan kerja pelayaran, dan analisis risiko bahaya (Job Safety Analysis / JSA).',
                        'materials' => [
                            [
                                'title' => 'Keselamatan Operasional Kapal dan Pencegahan Kecelakaan Kerja',
                                'type' => MaterialType::Teori,
                                'content' => "Berdasarkan pedoman ISM Code dan Code of Safe Working Practices for Merchant Seafarers (COSWP), mayoritas insiden kecelakaan maritim dipicu oleh faktor kesalahan manusia (human error). Setiap awak kapal wajib mematuhi safety culture:\n- Melaksanakan Permit to Work (PTW) sebelum memasuki Enclosed Space, bekerja di ketinggian (Working Aloft), atau bekerja di luar lambung (Working Overboard).\n- Menggunakan Alat Pelindung Diri (APD) lengkap: safety helmet, safety shoes bertutup baja, kacamata goggle, penutup telinga ear-muff, dan harness.\n- Selalu melakukan Toolbox Meeting sebelum pekerjaan berisiko dimulai.",
                            ],
                        ],
                    ],
                    [
                        'code' => '4.2',
                        'title' => 'Pencegahan Pencemaran Lingkungan Laut (MARPOL 73/78)',
                        'sort_order' => 2,
                        'has_mandatory_practice' => false,
                        'summary' => 'Ketentuan 6 Annex MARPOL, Oil Record Book, Garbage Management Plan, dan zona perlindungan khusus (Special Areas).',
                        'materials' => [
                            [
                                'title' => 'Implementasi Konvensi MARPOL 73/78 di Kapal Niaga',
                                'type' => MaterialType::Teori,
                                'content' => "MARPOL 73/78 memuat 6 Lampiran (Annex) pencegahan pencemaran dari kapal:\n- Annex I: Minyak (kandungan minyak air got buang maksimal 15 ppm melalui Oily Water Separator).\n- Annex II: Zat Cair Beracun dalam bentuk curah (NLS).\n- Annex III: Zat Berbahaya dalam kemasan peti kemas (IMDG Code).\n- Annex IV: Kotoran Manusia / Tinja (Sewage).\n- Annex V: Sampah Kapal (Garbage) - larangan mutlak membuang plastik ke laut dalam kondisi apa pun.\n- Annex VI: Polusi Udara dan Efisiensi Energi Gas Buang Mesin Kapal.",
                            ],
                        ],
                    ],
                    [
                        'code' => '4.3',
                        'title' => 'Hubungan Antarpribadi dan Komunikasi Efektif di Lingkungan Multikultural',
                        'sort_order' => 3,
                        'has_mandatory_practice' => false,
                        'summary' => 'Dinamika sosial di kapal multinasional, mengatasi stres dan isolasi di laut, komunikasi maritime standard SMCP, serta larangan alkohol dan narkoba.',
                        'materials' => [
                            [
                                'title' => 'Komunikasi Sosial dan Pencegahan Kelelahan (Fatigue Management)',
                                'type' => MaterialType::Teori,
                                'content' => "Hidup berbulan-bulan di ruang terbatas di tengah laut menuntut toleransi tinggi antar awak kapal yang memiliki perbedaan latar belakang budaya, suku, dan bahasa. Komunikasi standar pelayaran mengacu pada IMO Standard Marine Communication Phrases (SMCP).\n\nAwak kapal wajib menjaga pola tidur teratur sesuai batas jam istirahat MLC 2006 (minimal 10 jam dalam 24 jam dan 77 jam dalam 7 hari) guna mencegah kelelahan ekstrem (fatigue) yang membahayakan tugas jaga navigasi dan kamar mesin.",
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'BAB-V',
                'title' => 'Bab V: Pencegahan & Penanganan Kekerasan serta Pelecehan di Lingkungan Maritim (STCW MSC.560(108))',
                'sort_order' => 5,
                'sub_topics' => [
                    [
                        'code' => '5.1',
                        'title' => 'Pemahaman Kekerasan, Perundungan (Bullying), dan Pelecehan di Kapal',
                        'sort_order' => 1,
                        'has_mandatory_practice' => false,
                        'summary' => 'Definisi kekerasan psikologis, perundungan fisik, pelecehan verbal, dan diskriminasi di tempat kerja maritim terisolasi.',
                        'materials' => [
                            [
                                'title' => 'Bentuk dan Dampak Kekerasan di Ruang Kerja Kapal',
                                'type' => MaterialType::Teori,
                                'content' => "Kapal merupakan lingkungan kerja yang tertutup di mana awak kapal tinggal dan bekerja di lokasi yang sama selama berbulan-bulan. Perundungan (bullying) dan pelecehan tidak hanya merusak martabat korban, namun secara langsung mengganggu konsentrasi tugas dan membahayakan keselamatan pelayaran seluruh kapal.\n\nBentuk-bentuk tindakan yang dilarang:\n1. Perundungan Psikologis: Mengintimidasi, mengucilkan, merendahkan rekan kerja junior/cadet secara terus-menerus.\n2. Kekerasan Fisik: Pemukulan, ancaman senjata tajam, penahanan paksa di kabin.\n3. Pelecehan Verbal: Ujaran kebencian, candaan rasisme atau seksisme, penghinaan latar belakang keluarga.",
                            ],
                        ],
                    ],
                    [
                        'code' => '5.2',
                        'title' => 'Regulasi STCW Amandemen Resolusi MSC.560(108) dan Kontinum Bahaya',
                        'sort_order' => 2,
                        'has_mandatory_practice' => false,
                        'summary' => 'Amandemen STCW efektif 1 Januari 2026 tentang kompetensi wajib pencegahan dan respons kekerasan serta pelecehan seksual di kapal.',
                        'materials' => [
                            [
                                'title' => 'Kerangka Regulasi IMO MSC.560(108) dan Konvensi ILO 190',
                                'type' => MaterialType::Teori,
                                'content' => "Komite Keselamatan Maritim IMO (MSC) mengadopsi Resolusi MSC.560(108) yang mengamandemen STCW Code Bab VI Tabel A-VI/1-4 (PSSR) dan mewajibkan setiap pelaut memiliki kompetensi formal dalam:\n- Mengenali kontinum bahaya perilaku tidak pantas mulai dari candaan ofensif hingga kekerasan seksual berat.\n- Memahami dampak trauma psikologis korban dan konsekuensi hukum pidana internasional di pelabuhan singgah.\n- Menghapus tradisi perpeloncoan (hazing) taruna prala / kelasi baru yang melanggar hak asasi manusia pelaut.",
                                'illustrations' => [
                                    ['file' => 'materials/bab5_kekerasan_pelecehan/sub5_2_regulasi_stcw_kontinum_bahaya/sub5_2_regulasi_stcw_kontinum_bahaya_img01.jpg', 'caption' => 'Gambar 5.1: Diagram Kontinum Bahaya Perilaku di Kapal (Amandemen STCW MSC.560(108))'],
                                ],
                            ],
                        ],
                    ],
                    [
                        'code' => '5.3',
                        'title' => 'Prosedur Pelaporan Rahasia, Perlindungan Saksi / Whistleblower, dan Pendampingan Korban',
                        'sort_order' => 3,
                        'has_mandatory_practice' => false,
                        'summary' => 'Saluran pengaduan independen perusahaan (helpline 24/7), perlindungan terhadap pembalasan (non-retaliation), dan konseling medis trauma.',
                        'materials' => [
                            [
                                'title' => 'Mekanisme Pengaduan dan Respons Darurat Korban di Kapal',
                                'type' => MaterialType::Teori,
                                'content' => "Setiap perusahaan pelayaran wajib menyediakan saluran pelaporan independen yang dapat diakses korban maupun saksi (Bystander Intervention) secara anonim tanpa takut akan pembalasan jabatan.\n\nLangkah-langkah penanganan insiden di laut:\n1. Amankan korban di lingkungan yang terjamin aman dan pisahkan dari terduga pelaku.\n2. Berikan pertolongan pertama fisik dan pendampingan psikologis awal oleh perwira medis kapal.\n3. Catat dan amankan bukti kejadian, pesan digital, atau rekaman CCTV.\n4. Laporkan ke Designated Person Ashore (DPA) dan otoritas pelabuhan berikutnya untuk proses investigasi hukum.",
                            ],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'BAB-VI',
                'title' => 'Bab VI: Dokumen dan Hak-Hak Perlindungan Kepelautan (Maritime Labour Convention / MLC 2006)',
                'sort_order' => 6,
                'sub_topics' => [
                    [
                        'code' => '6.1',
                        'title' => 'Perjanjian Kerja Laut (PKL / Seafarer Employment Agreement)',
                        'sort_order' => 1,
                        'has_mandatory_practice' => false,
                        'summary' => 'Syarat sah PKL, hak upah, hak cuti berbayar, jaminan asuransi, dan masa kontrak kerja di kapal niaga.',
                        'materials' => [
                            [
                                'title' => 'Ketentuan Pokok Perjanjian Kerja Laut Sesuai MLC 2006 Judul 2',
                                'type' => MaterialType::Teori,
                                'content' => "Perjanjian Kerja Laut (PKL) adalah kontrak hukum yang mengikat antara pelaut dan pemilik kapal (shipowner). Berdasarkan MLC 2006 Reg. 2.1:\n- Setiap pelaut wajib memiliki salinan asli PKL yang telah ditandatangani sebelum naik kapal.\n- PKL harus mencantumkan rincian upah pokok, lembur, hak cuti tahunan minimal 2.5 hari per bulan kerja, tunjangan repatriasi, dan kompensasi kecelakaan/kematian.\n- Tidak boleh ada pungutan biaya penempatan (placement fee) yang dibebankan kepada pelaut oleh agen pengawakan.",
                            ],
                        ],
                    ],
                    [
                        'code' => '6.2',
                        'title' => 'Hak Repatriasi dan Kompensasi Finansial Pelaut',
                        'sort_order' => 2,
                        'has_mandatory_practice' => false,
                        'summary' => 'Kewajiban pemilik kapal memulangkan pelaut tanpa biaya saat kontrak selesai, kapal tenggelam, atau sakit parah di luar negeri.',
                        'materials' => [
                            [
                                'title' => 'Jaminan Hak Repatriasi dan Asuransi Penelantaran Pelaut',
                                'type' => MaterialType::Teori,
                                'content' => "Sesuai Standar A2.5 MLC 2006, pemilik kapal bertanggung jawab penuh atas biaya pemulangan (repatriasi) pelaut kembali ke negara asal atau tempat penerimaan kerja.\n\nPelaut berhak dipulangkan apabila:\n1. Masa kerja maksimal 11 bulan berturut-turut telah berakhir.\n2. Terjadi insiden kapal karam, kebakaran total, atau pembajakan.\n3. Kondisi medis darurat yang memerlukan penanganan di darat.\n4. Kasus penelantaran kapal (abandonment) di mana asuransi P&I Club / sertifikat jaminan finansial MLC wajib menanggung gaji tertunggak maksimal 4 bulan dan tiket kepulangan.",
                            ],
                        ],
                    ],
                    [
                        'code' => '6.3',
                        'title' => 'Standar Akomodasi, Makanan, dan Fasilitas Rekreasi di Atas Kapal',
                        'sort_order' => 3,
                        'has_mandatory_practice' => false,
                        'summary' => 'Kebutuhan gizi kalori pelaut, suplai air bersih, sanitasi kabin, pencahayaan, ventilasi, dan akses komunikasi ke keluarga.',
                        'materials' => [
                            [
                                'title' => 'Kesejahteraan Hidup Pelaut di Kapal Berdasarkan MLC 2006 Judul 3',
                                'type' => MaterialType::Teori,
                                'content' => "Kebugaran fisik dan mental pelaut sangat dipengaruhi oleh kelayakan ruang tinggal dan pasokan makanan:\n- Makanan dan air minum harus disediakan gratis oleh pemilik kapal, memenuhi standar kecukupan nutrisi, higienis, dan menghormati keyakinan agama awak kapal.\n- Juru masak kapal (Chief Cook) wajib memiliki sertifikat kompetensi keahlian memasak higienis maritim.\n- Kapal wajib menyediakan akses internet dan fasilitas komunikasi terjangkau agar pelaut dapat berhubungan dengan keluarga.",
                            ],
                        ],
                    ],
                    [
                        'code' => '6.4',
                        'title' => 'Prosedur Pengaduan Pelanggaran Hak di Kapal dan di Darat (On-board & On-shore Complaint)',
                        'sort_order' => 4,
                        'has_mandatory_practice' => false,
                        'summary' => 'Tata cara pelaporan sengketa gaji/kondisi kerja kepada Nakhoda, serikat pelaut (KPI/ITF), dan Petugas Port State Control (PSC).',
                        'materials' => [
                            [
                                'title' => 'Mekanisme Penegakan Hukum dan Hak Mengadu Pelaut',
                                'type' => MaterialType::Teori,
                                'content' => "MLC 2006 Regulation 5.1.5 mengatur Prosedur Pengaduan di Atas Kapal (On-board Complaint Procedure):\n1. Pelaut menyampaikan keluhan kepada atasan langsung / kepala kerja departemen.\n2. Jika tidak terselesaikan dalam 5 hari, keluhan diajukan langsung kepada Nakhoda.\n3. Nakhoda wajib mencatat dan berusaha menyelesaikan masalah secara objektif.\n4. Jika penyelesaian gagal, pelaut berhak melapor langsung ke instansi perhubungan laut negara bendera kapal, serikat pekerja maritim (KPI / ITF), atau pemeriksa Port State Control (PSC) di pelabuhan persinggahan tanpa ada diskriminasi.",
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($curriculum as $topicData) {
            $topic = Topic::query()->updateOrCreate(
                ['course_id' => $course->id, 'code' => $topicData['code']],
                [
                    'title' => $topicData['title'],
                    'sort_order' => $topicData['sort_order'],
                    'description' => "Kurikulum {$topicData['title']} standar STCW dan IMO Model Course Poltekpel Barombong.",
                ]
            );

            foreach ($topicData['sub_topics'] as $subTopicData) {
                $subTopic = SubTopic::query()->updateOrCreate(
                    ['topic_id' => $topic->id, 'code' => $subTopicData['code']],
                    [
                        'title' => $subTopicData['title'],
                        'sort_order' => $subTopicData['sort_order'],
                        'has_mandatory_practice' => $subTopicData['has_mandatory_practice'],
                        'summary' => $subTopicData['summary'],
                    ]
                );

                foreach ($subTopicData['materials'] as $materialIdx => $matData) {
                    $material = LearningMaterial::query()->updateOrCreate(
                        ['sub_topic_id' => $subTopic->id, 'title' => $matData['title']],
                        [
                            'material_type' => $matData['type'],
                            'structured_content' => $matData['content'],
                            'practice_worksheet_instructions' => $matData['practice_instructions'] ?? null,
                            'sort_order' => $materialIdx + 1,
                            'is_published' => true,
                        ]
                    );

                    if (isset($matData['illustrations'])) {
                        foreach ($matData['illustrations'] as $imgIdx => $illData) {
                            MaterialIllustration::query()->updateOrCreate(
                                ['learning_material_id' => $material->id, 'image_path' => $illData['file']],
                                [
                                    'caption' => $illData['caption'],
                                    'sort_order' => $imgIdx + 1,
                                ]
                            );
                        }
                    }
                }

                $quiz = Quiz::query()->updateOrCreate(
                    ['sub_topic_id' => $subTopic->id],
                    [
                        'course_id' => $course->id,
                        'topic_id' => $topic->id,
                        'title' => "Kuis Evaluasi Sub Topik {$subTopic->code}: {$subTopic->title}",
                        'description' => "Evaluasi pemahaman materi {$subTopic->title}. Terdiri dari soal pilihan ganda dinilai otomatis dan esai dinilai langsung oleh Dosen.",
                        'passing_grade' => 70.00,
                        'duration_minutes' => 20,
                        'max_attempts' => 3,
                        'is_published' => true,
                        'created_by' => $dosenPst?->id,
                    ]
                );

                $this->seedQuizQuestions($quiz, $subTopic->code, $subTopic->title);
            }
        }

        $finalExam = FinalExam::query()->updateOrCreate(
            ['course_id' => $course->id],
            [
                'title' => 'Ujian Akhir Komprehensif: Keselamatan Dasar bagi Pelaut (BST)',
                'description' => 'Ujian Akhir gabungan seluruh 6 Bab materi BST standar STCW/IMO Model Course mencakup soal Pilihan Ganda (40%), Esai Pemahaman Komprehensif (30%), dan Penilaian Praktik Lapangan (30%).',
                'passing_grade' => 70.00,
                'duration_minutes' => 90,
                'has_practice_component' => true,
                'practice_instructions' => "PETUNJUK PENILAIAN PRAKTIK UJIAN AKHIR BST POLTEKPEL BAROMBONG:\n1. Taruna wajib mengunggah rekap portofolio bukti uji praktik: Survival Kolam Latih (PST), Fire Ground (FPFF), Resusitasi Jantung Paru & Balut Bidai (EFA).\n2. Format unggahan berupa file PDF portofolio atau gabungan foto kegiatan yang telah diverifikasi oleh Instruktur Penguji.\n3. Dosen penguji memberikan skor praktik (0-100), catatan evaluasi kompetensi, dan status kelulusan praktik.",
                'pg_weight' => 40,
                'essay_weight' => 30,
                'practice_weight' => 30,
                'is_published' => true,
                'created_by' => $dosenPst?->id,
            ]
        );

        $this->seedFinalExamQuestions($finalExam);
    }

    private function seedQuizQuestions(Quiz $quiz, string $subTopicCode, string $subTopicTitle): void
    {
        $mcQuestions = [
            '1.1' => [
                'text' => 'Berapakah pola isyarat alarm bahaya umum (General Emergency Alarm) di atas kapal niaga sesuai ketentuan SOLAS?',
                'options' => [
                    'A' => '1 tiupan panjang terus menerus selama 1 menit',
                    'B' => '7 tiupan pendek disusul 1 tiupan panjang secara berturut-turut',
                    'C' => '3 tiupan pendek berulang-ulang',
                    'D' => '2 tiupan panjang berselang 10 detik',
                ],
                'correct' => 'B',
            ],
            '1.2' => [
                'text' => 'Berapa waktu maksimal yang dipersyaratkan untuk mengenakan Lifejacket standar SOLAS tanpa bantuan orang lain?',
                'options' => [
                    'A' => '1 menit (60 detik)',
                    'B' => '3 menit',
                    'C' => '5 menit',
                    'D' => '30 detik',
                ],
                'correct' => 'A',
            ],
            '1.3' => [
                'text' => 'Pada kedalaman berapakah Hydrostatic Release Unit (HRU) akan melepaskan rakit penolong secara otomatis saat kapal tenggelam?',
                'options' => [
                    'A' => 'Antara 0,5 sampai 1 meter',
                    'B' => 'Antara 1,5 sampai 4 meter',
                    'C' => 'Antara 5 sampai 10 meter',
                    'D' => 'Tepat pada kedalaman 15 meter',
                ],
                'correct' => 'B',
            ],
            '1.4' => [
                'text' => 'Posisi mengapung mandiri yang direkomendasikan untuk menahan pengeluaran panas tubuh (hipotermia) saat mengenakan lifejacket di air dingin adalah...',
                'options' => [
                    'A' => 'Posisi Terlentang Terbuka',
                    'B' => 'HELP (Heat Escape Lessening Posture)',
                    'C' => 'Posisi Renang Gaya Dada',
                    'D' => 'Posisi Menyelam Vertikal',
                ],
                'correct' => 'B',
            ],
            '2.1' => [
                'text' => 'Manakah di bawah ini yang merupakan klasifikasi kebakaran Kelas B pada standar maritim?',
                'options' => [
                    'A' => 'Kebakaran bahan padat organik seperti kayu dan kertas',
                    'B' => 'Kebakaran cairan mudah terbakar seperti solar, pelumas, dan bensin',
                    'C' => 'Kebakaran gas cair bertekanan',
                    'D' => 'Kebakaran pada kabel dan instalasi listrik bertegangan',
                ],
                'correct' => 'B',
            ],
            '2.2' => [
                'text' => 'Pada silinder SCBA, pada tekanan berapakah peluit peringatan sisa udara (low pressure whistle warning) mulai berbunyi?',
                'options' => [
                    'A' => 'Sekitar 200 Bar',
                    'B' => 'Sekitar 100 Bar',
                    'C' => 'Sekitar 50 Bar (memberi waktu evakuasi 5-10 menit)',
                    'D' => 'Tepat saat udara habis total di 0 Bar',
                ],
                'correct' => 'C',
            ],
            '2.3' => [
                'text' => 'Teknik pemadaman api dengan menyelimuti permukaan bahan bakar menggunakan busa pemadam untuk memutus suplai oksigen disebut metode...',
                'options' => [
                    'A' => 'Cooling (Pendinginan)',
                    'B' => 'Smothering (Penyelimutan / Isolasi Oksigen)',
                    'C' => 'Starvation (Pemisahan Bahan Bakar)',
                    'D' => 'Inhibition (Pemutusan Rantai Kimia)',
                ],
                'correct' => 'B',
            ],
            '3.1' => [
                'text' => 'Berapakah perbandingan kompresi dada dan napas buatan pada Resusitasi Jantung Paru (RJP/CPR) dewasa satu penolong?',
                'options' => [
                    'A' => '15 kompresi : 2 napas buatan',
                    'B' => '30 kompresi : 2 napas buatan',
                    'C' => '30 kompresi : 5 napas buatan',
                    'D' => '50 kompresi : 1 napas buatan',
                ],
                'correct' => 'B',
            ],
            '3.2' => [
                'text' => 'Tandu khusus kapal yang dirancang fleksibel untuk mengevakuasi korban melalui palka sempit dan tangga kapal tegak lurus adalah...',
                'options' => [
                    'A' => 'Tandu Lipat Alumunium Biasa',
                    'B' => 'Tandu Neil Robertson',
                    'C' => 'Long Spine Board Tanpa Tali',
                    'D' => 'Tandu Sorong Kursi Roda',
                ],
                'correct' => 'B',
            ],
            '5.2' => [
                'text' => 'Resolusi IMO berapakah yang mengamandemen STCW Code mengenai kompetensi wajib pencegahan dan penanganan kekerasan serta pelecehan seksual di kapal?',
                'options' => [
                    'A' => 'Resolusi MSC.560(108)',
                    'B' => 'Resolusi A.800(19)',
                    'C' => 'Resolusi MEPC.201(62)',
                    'D' => 'Resolusi FAL.5(39)',
                ],
                'correct' => 'A',
            ],
        ];

        $defaultMc = [
            'text' => "Tindakan utama yang harus diprioritaskan seorang pelaut dalam memahami materi {$subTopicTitle} adalah...",
            'options' => [
                'A' => 'Memprioritaskan keselamatan jiwa di atas segala aspek operasional kapal',
                'B' => 'Mengabaikan prosedur demi kecepatan kerja',
                'C' => 'Menunggu perintah nakhoda tanpa tindakan keselamatan darurat',
                'D' => 'Meninggalkan tugas jaga tanpa melapor kepada perwira jaga',
            ],
            'correct' => 'A',
        ];

        $mcData = $mcQuestions[$subTopicCode] ?? $defaultMc;

        QuizQuestion::query()->updateOrCreate(
            ['quiz_id' => $quiz->id, 'sort_order' => 1],
            [
                'question_type' => QuestionType::MultipleChoice,
                'question_text' => $mcData['text'],
                'options' => $mcData['options'],
                'correct_option' => $mcData['correct'],
                'max_score' => 50.00,
            ]
        );

        QuizQuestion::query()->updateOrCreate(
            ['quiz_id' => $quiz->id, 'sort_order' => 2],
            [
                'question_type' => QuestionType::Essay,
                'question_text' => "Jelaskan secara ringkas dan sistematis penerapan prosedur keselamatan pada sub materi '{$subTopicTitle}' saat Anda bertugas di atas kapal niaga!",
                'options' => null,
                'correct_option' => null,
                'max_score' => 50.00,
            ]
        );
    }

    private function seedFinalExamQuestions(FinalExam $exam): void
    {
        $questions = [
            [
                'type' => QuestionType::MultipleChoice,
                'text' => 'Bila nakhoda memerintahkan "Abandon Ship", apa tindakan pertama yang wajib dilakukan pelaut di muster station?',
                'options' => [
                    'A' => 'Langsung melompat ke laut tanpa pelampung',
                    'B' => 'Memakai pakaian hangat tebal, mengenakan lifejacket dengan benar, dan mengikuti aba-aba komandan sekoci',
                    'C' => 'Kembali ke kabin mengambil barang berharga',
                    'D' => 'Menyalakan flare di dalam ruang akomodasi',
                ],
                'correct' => 'B',
                'score' => 20.00,
            ],
            [
                'type' => QuestionType::MultipleChoice,
                'text' => 'Mengapa air laut dilarang keras untuk dikonsumsi saat bertahan hidup di rakit penolong?',
                'options' => [
                    'A' => 'Dapat memicu dehidrasi ekstrem dan kegagalan fungsi ginjal akut karena kepekatan garam tinggi',
                    'B' => 'Menyebabkan kantuk yang berlebihan',
                    'C' => 'Membuat nafsu makan bertambah besar',
                    'D' => 'Menurunkan daya apung rakit penolong',
                ],
                'correct' => 'A',
                'score' => 20.00,
            ],
            [
                'type' => QuestionType::MultipleChoice,
                'text' => 'Berapa ppm batasan maksimum kandungan minyak yang diizinkan dibuang ke laut melalui Oily Water Separator (OWS) sesuai MARPOL Annex I?',
                'options' => [
                    'A' => '5 ppm',
                    'B' => '15 ppm',
                    'C' => '50 ppm',
                    'D' => '100 ppm',
                ],
                'correct' => 'B',
                'score' => 20.00,
            ],
            [
                'type' => QuestionType::MultipleChoice,
                'text' => 'Berdasarkan amandemen STCW MSC.560(108), bagaimana respon seorang pelaut jika melihat tindakan perundungan (bullying) atau pelecehan seksual di atas kapal?',
                'options' => [
                    'A' => 'Mendiamkannya karena menganggap bagian dari tradisi pelaut',
                    'B' => 'Melakukan intervensi aktif (Bystander Intervention), mendukung korban, dan melapor melalui prosedur resmi',
                    'C' => 'Merekam dan membagikannya ke media sosial secara terbuka',
                    'D' => 'Membalas pelaku dengan kekerasan fisik di kamar mesin',
                ],
                'correct' => 'B',
                'score' => 20.00,
            ],
            [
                'type' => QuestionType::MultipleChoice,
                'text' => 'Sesuai MLC 2006, berapakah jumlah jam istirahat minimum yang wajib diberikan kepada awak kapal dalam kurun waktu 7 hari?',
                'options' => [
                    'A' => '40 jam',
                    'B' => '77 jam',
                    'C' => '90 jam',
                    'D' => '24 jam',
                ],
                'correct' => 'B',
                'score' => 20.00,
            ],
            [
                'type' => QuestionType::Essay,
                'text' => 'Uraikan secara detail langkah-langkah penegakan rakit penolong tiup (Inflatable Liferaft) yang terbalik di laut, mulai dari posisi di air, tali penegak, hingga berhasil naik ke dalam rakit!',
                'options' => null,
                'correct' => null,
                'score' => 50.00,
            ],
            [
                'type' => QuestionType::Essay,
                'text' => 'Jelaskan prosedur penggunaan SCBA dan tindakan regu pemadam saat memasuki ruang kamar mesin kapal yang terbakar dan dipenuhi asap pekat!',
                'options' => null,
                'correct' => null,
                'score' => 50.00,
            ],
        ];

        foreach ($questions as $idx => $q) {
            FinalExamQuestion::query()->updateOrCreate(
                ['final_exam_id' => $exam->id, 'sort_order' => $idx + 1],
                [
                    'question_type' => $q['type'],
                    'question_text' => $q['text'],
                    'options' => $q['options'],
                    'correct_option' => $q['correct'],
                    'max_score' => $q['score'],
                ]
            );
        }
    }
}
