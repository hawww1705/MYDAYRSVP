<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Enums\PaxRule;
use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Media;
use App\Models\Organization;
use App\Models\RsvpLog;
use App\Models\Theme;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureDemoImagesExist();

        // 5 Preset Tema Sistem (CSS variables / design tokens)
        $presets = [
            [
                'slug' => 'gelap-sinematik-marun',
                'name' => 'Gelap Sinematik Marun',
                'description' => 'Nuansa marun sinematik dengan aksen emas hangat dan tipografi klasik berkelas.',
                'default_tokens' => [
                    '--color-primary' => '#D4AF37',
                    '--color-accent' => '#E8CFA0',
                    '--color-bg' => '#2A0A10',
                    '--color-surface' => '#3A1219',
                    '--color-text' => '#FAF4EE',
                    '--color-muted' => '#D6C3BA',
                    '--color-overlay' => 'rgba(20, 4, 7, 0.72)',
                    '--font-heading' => "'Playfair Display', Georgia, serif",
                    '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
                    '--radius' => '1rem',
                ],
            ],
            [
                'slug' => 'putih-dan-emas',
                'name' => 'Putih dan Emas',
                'description' => 'Latar putih gading bersih dipadukan emas sampanye yang abadi dan anggun.',
                'default_tokens' => [
                    '--color-primary' => '#9A7B3E',
                    '--color-accent' => '#D4B97A',
                    '--color-bg' => '#FCFBF8',
                    '--color-surface' => '#FFFFFF',
                    '--color-text' => '#231F1A',
                    '--color-muted' => '#6E655B',
                    '--color-overlay' => 'rgba(35, 31, 26, 0.62)',
                    '--font-heading' => "'Cormorant Garamond', Georgia, serif",
                    '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
                    '--radius' => '1rem',
                ],
            ],
            [
                'slug' => 'sage-green',
                'name' => 'Sage Green',
                'description' => 'Palet hijau sage lembut dan alami, ideal untuk konsep garden wedding & intimate.',
                'default_tokens' => [
                    '--color-primary' => '#4C6B53',
                    '--color-accent' => '#92AC96',
                    '--color-bg' => '#F2F5F1',
                    '--color-surface' => '#FFFFFF',
                    '--color-text' => '#1E2B22',
                    '--color-muted' => '#5C6D60',
                    '--color-overlay' => 'rgba(30, 43, 34, 0.62)',
                    '--font-heading' => "'Playfair Display', Georgia, serif",
                    '--font-body' => "'Inter', system-ui, sans-serif",
                    '--radius' => '1.25rem',
                ],
            ],
            [
                'slug' => 'dusty-rose',
                'name' => 'Dusty Rose',
                'description' => 'Sentuhan romantis dusty rose dan krem lembut dengan kesan hangat dan intim.',
                'default_tokens' => [
                    '--color-primary' => '#9E5A63',
                    '--color-accent' => '#D9A7AE',
                    '--color-bg' => '#FAF3F3',
                    '--color-surface' => '#FFFFFF',
                    '--color-text' => '#332024',
                    '--color-muted' => '#73585D',
                    '--color-overlay' => 'rgba(51, 32, 36, 0.64)',
                    '--font-heading' => "'Cormorant Garamond', Georgia, serif",
                    '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
                    '--radius' => '1.15rem',
                ],
            ],
            [
                'slug' => 'navy-dan-emas',
                'name' => 'Navy dan Emas',
                'description' => 'Biru dongker elegan berpadu kilau emas klasik untuk resepsi malam yang megah.',
                'default_tokens' => [
                    '--color-primary' => '#C9A24B',
                    '--color-accent' => '#E4C87D',
                    '--color-bg' => '#0E1A2B',
                    '--color-surface' => '#16263E',
                    '--color-text' => '#F8FAFC',
                    '--color-muted' => '#B6C2D2',
                    '--color-overlay' => 'rgba(10, 18, 32, 0.74)',
                    '--font-heading' => "'DM Serif Display', Georgia, serif",
                    '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
                    '--radius' => '0.875rem',
                ],
            ],
        ];

        $defaultTheme = null;
        foreach ($presets as $preset) {
            $theme = Theme::query()->updateOrCreate(
                ['slug' => $preset['slug']],
                [
                    'organization_id' => null,
                    'name' => $preset['name'],
                    'description' => $preset['description'],
                    'default_tokens' => $preset['default_tokens'],
                    'layout_view' => 'invitations.themes.classic',
                    'is_active' => true,
                    'is_preset' => true,
                ]
            );
            if ($preset['slug'] === 'putih-dan-emas') {
                $defaultTheme = $theme;
            }
        }

        // Organisasi demo EO: MyDay Wedding Organizer
        $organization = Organization::query()->updateOrCreate(
            ['slug' => 'myday'],
            [
                'name' => 'MyDay Wedding Organizer',
            ]
        );

        // Akun super_admin (lintas EO)
        User::query()->updateOrCreate(
            ['email' => 'superadmin@rsvpapp.test'],
            [
                'organization_id' => null,
                'name' => 'Super Admin',
                'role' => UserRole::SuperAdmin,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        // Akun eo_admin untuk MyDay
        User::query()->updateOrCreate(
            ['email' => 'admin@myday.test'],
            [
                'organization_id' => $organization->id,
                'name' => 'Admin MyDay',
                'role' => UserRole::EoAdmin,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        // 1 Event pernikahan demo dengan semua section terisi
        $eventDate = now()->addDays(21)->setTime(9, 0);

        $event = Event::withoutGlobalScopes()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'slug' => 'pernikahan-raka-nadia',
            ],
            [
                'theme_id' => $defaultTheme?->id,
                'name' => 'Pernikahan Raka & Nadia',
                'groom_name' => 'Raka Pratama',
                'bride_name' => 'Nadia Kusuma',
                'couple_title' => 'Raka & Nadia',
                'event_date' => $eventDate,
                'ceremony_date' => $eventDate->copy()->setTime(9, 0),
                'reception_date' => $eventDate->copy()->setTime(11, 30),
                'venue' => 'Balai Kartini, Jakarta Selatan',
                'venue_address' => 'Jl. Jend. Gatot Subroto Kav. 37, Kuningan Timur, Jakarta Selatan',
                'maps_url' => 'https://maps.google.com/?q=Balai+Kartini+Jakarta',
                'rsvp_deadline' => now()->addDays(14)->setTime(23, 59),
                'pax_rule' => PaxRule::MaxAllocation,
                'allow_rsvp_without_code' => true,
                'wish_moderation' => false,
                'is_published' => true,
                'theme_tokens' => null,
                'sections' => Event::defaultSections(),
                'content' => [
                    'monogram' => 'R & N',
                    'hashtag' => '#RakaNadia2026',
                    'quote' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup agar kamu cenderung dan merasa tenteram kepadanya, serta dijadikan-Nya di antaramu rasa kasih dan sayang.',
                    'quote_source' => 'QS. Ar-Rum: 21',
                    'groom_full_name' => 'Raka Pratama Putra, S.T.',
                    'groom_parents' => 'Putra pertama dari Bapak Hendra Putra & Ibu Ratna Sari',
                    'groom_instagram' => 'rakapratama',
                    'bride_full_name' => 'Nadia Kusuma Dewi, S.E.',
                    'bride_parents' => 'Putri kedua dari Bapak Surya Kusuma & Ibu Dewi Lestari',
                    'bride_instagram' => 'nadiakusuma',
                    'sessions' => [
                        [
                            'title' => 'Akad Nikah',
                            'date' => $eventDate->format('Y-m-d'),
                            'start_time' => '09:00',
                            'end_time' => '10:30',
                            'venue' => 'Ruang Mawar, Balai Kartini',
                            'address' => 'Jl. Jend. Gatot Subroto Kav. 37, Kuningan Timur, Jakarta Selatan',
                            'maps_url' => 'https://maps.google.com/?q=Balai+Kartini+Jakarta',
                        ],
                        [
                            'title' => 'Resepsi Pernikahan',
                            'date' => $eventDate->format('Y-m-d'),
                            'start_time' => '11:30',
                            'end_time' => '14:30',
                            'venue' => 'Nusantara Hall, Balai Kartini',
                            'address' => 'Jl. Jend. Gatot Subroto Kav. 37, Kuningan Timur, Jakarta Selatan',
                            'maps_url' => 'https://maps.google.com/?q=Balai+Kartini+Jakarta',
                        ],
                    ],
                    'stories' => [
                        [
                            'title' => 'Pertama Bertemu',
                            'date' => 'Oktober 2021',
                            'description' => 'Dipertemukan dalam sebuah proyek kolaborasi di Jakarta Selatan dan mulai saling bertukar cerita.',
                        ],
                        [
                            'title' => 'Lamaran Resmi',
                            'date' => 'Juli 2025',
                            'description' => 'Dengan restu kedua orang tua, kami mengikat janji menuju jenjang pernikahan.',
                        ],
                        [
                            'title' => 'Hari Bahagia',
                            'date' => $eventDate->translatedFormat('F Y'),
                            'description' => 'Memulai babak baru sebagai keluarga bersama doa terbaik dari keluarga dan sahabat.',
                        ],
                    ],
                    'bank_accounts' => [
                        [
                            'bank' => 'BCA',
                            'account_number' => '5410889921',
                            'account_name' => 'Raka Pratama Putra',
                        ],
                        [
                            'bank' => 'Mandiri',
                            'account_number' => '1240009911223',
                            'account_name' => 'Nadia Kusuma Dewi',
                        ],
                    ],
                    'closing_text' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu kepada kedua mempelai.',
                    'whatsapp_template' => Event::defaultWhatsappTemplate(),
                ],
            ]
        );

        // 20 tamu contoh dengan access_code unik 12 karakter, sebagian tanpa no_wa
        // Format: [name, phone, access_code, pax_allocated, pax_confirmed, category, status, sent, opened, open_count, note]
        $sampleGuests = [
            ['Budi Santoso', '6281210001001', 'RN26BUDI0001', 2, 2, 'VIP', RsvpStatus::Attending, true, true, 3, 'Hadir bersama istri'],
            ['Siti Aminah', '6281210001002', 'RN26SITI0002', 2, 1, 'VIP', RsvpStatus::Attending, true, true, 2, null],
            ['Andi Wijaya', '6281210001003', 'RN26ANDI0003', 1, 0, 'Keluarga', RsvpStatus::Declined, true, true, 1, 'Sedang tugas luar kota'],
            ['Dewi Lestari', '6281210001004', 'RN26DEWI0004', 2, null, 'Keluarga', RsvpStatus::Pending, true, true, 2, null],
            ['Rizky Ramadhan', '6281210001005', 'RN26RIZK0005', 3, null, 'Partner', RsvpStatus::Pending, true, true, 1, null],
            ['Putri Maharani', '6281210001006', 'RN26PUTR0006', 2, 2, 'Media', RsvpStatus::Attending, true, true, 4, 'Meja dekat panggung'],
            ['Hendra Gunawan', '6281210001007', 'RN26HEND0007', 2, null, 'VIP', RsvpStatus::Pending, true, true, 1, null],
            ['Nadia Kusuma', '6281210001008', 'RN26NADI0008', 1, 1, 'Media', RsvpStatus::Attending, true, true, 2, null],
            ['Fajar Nugroho', '6281210001009', 'RN26FAJA0009', 2, null, 'Partner', RsvpStatus::Pending, true, false, 0, null],
            ['Maya Puspita', '6281210001010', 'RN26MAYA0010', 2, null, 'Keluarga', RsvpStatus::Pending, true, false, 0, null],
            ['Dimas Saputra', '6281210001011', 'RN26DIMA0011', 4, 3, 'VIP', RsvpStatus::Attending, true, true, 2, 'Butuh kursi bayi'],
            ['Ratna Sari', '6281210001012', 'RN26RATN0012', 1, 0, 'Media', RsvpStatus::Declined, true, true, 1, 'Ada acara keluarga bersamaan'],
            ['Bagus Setiawan', '6281210001013', 'RN26BAGU0013', 2, null, 'Partner', RsvpStatus::Pending, true, true, 1, null],
            ['Larasati Putri', '6281210001014', 'RN26LARA0014', 2, 2, 'VIP', RsvpStatus::Attending, true, true, 3, null],
            ['Arif Hidayat', null, 'RN26ARIF0015', 1, null, 'Rekan Kerja', RsvpStatus::Pending, false, false, 0, null],
            ['Tania Oktaviani', null, 'RN26TANI0016', 2, null, 'Rekan Kerja', RsvpStatus::Pending, false, false, 0, null],
            ['Yusuf Maulana', '6281210001017', 'RN26YUSU0017', 3, 2, 'Keluarga', RsvpStatus::Attending, true, true, 2, null],
            ['Kartika Dewi', '6281210001018', 'RN26KART0018', 2, null, 'VIP', RsvpStatus::Pending, false, false, 0, null],
            ['Eko Prasetyo', '6281210001019', 'RN26EKOP0019', 1, null, 'Partner', RsvpStatus::Pending, false, false, 0, null],
            ['Wulan Permata', '6281210001020', 'RN26WULA0020', 2, 2, 'Keluarga', RsvpStatus::Attending, true, true, 2, null],
        ];

        $seededGuests = [];

        foreach ($sampleGuests as $index => [$name, $phone, $accessCode, $allocated, $confirmed, $category, $status, $sent, $opened, $openCount, $guestNote]) {
            $sentAt = $sent ? now()->subDays(3)->addMinutes($index * 10) : null;
            $openedAt = $opened ? now()->subDays(2)->addMinutes($index * 15) : null;
            $respondedAt = $status !== RsvpStatus::Pending ? now()->subDay()->addMinutes($index * 20) : null;
            $rsvpSource = $status !== RsvpStatus::Pending ? RsvpLogSource::Web->value : null;

            $guest = Guest::withoutGlobalScopes()->updateOrCreate(
                [
                    'event_id' => $event->id,
                    'access_code' => $accessCode,
                ],
                [
                    'organization_id' => $organization->id,
                    'name' => $name,
                    'phone' => $phone,
                    'pax_allocated' => $allocated,
                    'pax_confirmed' => $confirmed,
                    'category' => $category,
                    'guest_note' => $guestNote,
                    'rsvp_status' => $status,
                    'link_sent_at' => $sentAt,
                    'opened_at' => $openedAt,
                    'first_opened_at' => $openedAt,
                    'last_opened_at' => $openedAt?->copy()->addHours(2),
                    'open_count' => $openCount,
                    'responded_at' => $respondedAt,
                    'rsvp_source' => $rsvpSource,
                ]
            );

            $seededGuests[$index] = $guest;

            if ($status !== RsvpStatus::Pending && $guest->rsvpLogs()->withoutGlobalScopes()->count() === 0) {
                RsvpLog::withoutGlobalScopes()->create([
                    'organization_id' => $organization->id,
                    'event_id' => $event->id,
                    'guest_id' => $guest->id,
                    'user_id' => null,
                    'source' => RsvpLogSource::Web,
                    'from_rsvp_status' => RsvpStatus::Pending,
                    'to_rsvp_status' => $status,
                    'from_pax_confirmed' => null,
                    'to_pax_confirmed' => $confirmed,
                    'note' => $guestNote ?? 'Konfirmasi langsung melalui halaman undangan.',
                ]);
            }
        }

        // Contoh media undangan (file WebP di public/demo/)
        $sampleMedia = [
            [MediaCollection::Cover, null, 'demo/cover-raka-nadia.webp', 'Sampul Raka & Nadia', 'Momen kebersamaan kami', 1],
            [MediaCollection::Groom, null, 'demo/groom-raka.webp', 'Raka Pratama', 'Mempelai Pria', 1],
            [MediaCollection::Bride, null, 'demo/bride-nadia.webp', 'Nadia Kusuma', 'Mempelai Wanita', 1],
            [MediaCollection::Gallery, null, 'demo/gallery-1.webp', 'Prewedding I', 'Taman Kota Jakarta', 1],
            [MediaCollection::Gallery, null, 'demo/gallery-2.webp', 'Prewedding II', 'Senja di Pelabuhan', 2],
            [MediaCollection::Gallery, null, 'demo/gallery-3.webp', 'Prewedding III', 'Sesi Studio Klasik', 3],
            [MediaCollection::Qris, null, 'demo/qris-sample.webp', 'QRIS Hadiah', 'Scan QRIS untuk hadiah digital', 1],
        ];

        foreach ($sampleMedia as [$collection, $sectionKey, $filePath, $title, $caption, $sortOrder]) {
            Media::withoutGlobalScopes()->updateOrCreate(
                [
                    'event_id' => $event->id,
                    'file_path' => $filePath,
                ],
                [
                    'organization_id' => $organization->id,
                    'type' => 'image',
                    'collection' => $collection,
                    'section_key' => $sectionKey,
                    'disk' => 'public',
                    'mime_type' => 'image/webp',
                    'file_size' => 18432,
                    'title' => $title,
                    'caption' => $caption,
                    'sort_order' => $sortOrder,
                ]
            );
        }

        // Contoh ucapan tamu (wishes)
        $sampleWishes = [
            [0, 'Selamat menempuh hidup baru Raka & Nadia! Semoga selalu diberkahi kebahagiaan.', true],
            [1, 'Barakallah, semoga menjadi keluarga sakinah mawaddah warahmah.', false],
            [2, 'Mohon maaf belum bisa hadir langsung karena dinas, doa terbaik untuk kalian berdua!', false],
            [5, 'Tidak sabar merayakan hari bahagia kalian di Balai Kartini!', false],
            [10, 'Selamat berbahagia Raka & Nadia, langgeng sampai menua bersama!', false],
            [13, 'Turut berbahagia melihat perjalanan cinta kalian akhirnya berlabuh di pelaminan.', false],
            [16, 'Semoga menjadi keluarga yang penuh berkah dan kehangatan.', false],
        ];

        foreach ($sampleWishes as [$guestIndex, $message, $isPinned]) {
            $guest = $seededGuests[$guestIndex] ?? null;
            if ($guest === null) {
                continue;
            }

            Wish::withoutGlobalScopes()->updateOrCreate(
                [
                    'event_id' => $event->id,
                    'guest_id' => $guest->id,
                ],
                [
                    'organization_id' => $organization->id,
                    'sender_name' => $guest->name,
                    'message' => $message,
                    'is_approved' => true,
                    'is_pinned' => $isPinned,
                ]
            );
        }
    }

    private function ensureDemoImagesExist(): void
    {
        if (! function_exists('imagewebp')) {
            return;
        }

        $dir = public_path('demo');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $files = [
            'cover-raka-nadia.webp' => [1200, 800, [130, 96, 64]],
            'groom-raka.webp' => [600, 600, [76, 94, 108]],
            'bride-nadia.webp' => [600, 600, [158, 106, 114]],
            'gallery-1.webp' => [900, 600, [94, 118, 99]],
            'gallery-2.webp' => [900, 600, [154, 123, 62]],
            'gallery-3.webp' => [900, 600, [90, 74, 68]],
            'qris-sample.webp' => [480, 480, [45, 55, 72]],
        ];

        foreach ($files as $name => [$w, $h, $rgb]) {
            $path = $dir.DIRECTORY_SEPARATOR.$name;
            if (File::exists($path)) {
                continue;
            }

            $img = imagecreatetruecolor($w, $h);
            $bg = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
            $border = imagecolorallocate($img, min(255, $rgb[0] + 40), min(255, $rgb[1] + 40), min(255, $rgb[2] + 40));
            imagefill($img, 0, 0, $bg);
            imagerectangle($img, 24, 24, $w - 25, $h - 25, $border);
            imagewebp($img, $path, 78);
            imagedestroy($img);
        }
    }
}
