<?php
declare(strict_types=1);

class WaParserService
{
    /**
     * Deterministically parse WhatsApp announcement text into a structured schedule entry.
     */
    public static function parseAnnouncement(string $rawText): array
    {
        if (class_exists('GeminiClient') && GeminiClient::isConfigured() && trim($rawText) !== '') {
            $system = 'Ekstrak pengumuman WhatsApp pesantren menjadi JSON dengan field persis: title (string), division (salah satu: taklim, kebersihan, dapur, keamanan), target_audience (string), frequency (string), time_range (string, contoh 06:00 - 07:30 WIB), kamar_assigned (string), location (string).';
            $res = GeminiClient::generateJson("Teks pengumuman:\n" . $rawText, $system, [
                'temperature' => 0.1,
                'max_tokens' => 300,
            ]);
            if ($res['ok'] && is_array($res['data'])) {
                $d = $res['data'];
                $allowedDivs = ['taklim', 'kebersihan', 'dapur', 'keamanan'];
                $div = in_array($d['division'] ?? '', $allowedDivs, true) ? (string) $d['division'] : 'taklim';
                if (!empty($d['title']) && !empty($d['time_range'])) {
                    return [
                        'title' => trim((string) $d['title']),
                        'division' => $div,
                        'target_audience' => trim((string) ($d['target_audience'] ?? 'Santri Putra & Putri')),
                        'frequency' => trim((string) ($d['frequency'] ?? 'Mingguan')),
                        'time_range' => trim((string) $d['time_range']),
                        'kamar_assigned' => trim((string) ($d['kamar_assigned'] ?? 'Kamar Terjadwal')),
                        'location' => trim((string) ($d['location'] ?? 'Area Asrama Pondok')),
                    ];
                }
            }
        }

        $lower = mb_strtolower($rawText);

        $division = 'taklim';
        if (str_contains($lower, 'dapur') || str_contains($lower, 'masak') || str_contains($lower, 'konsumsi') || str_contains($lower, 'beras')) {
            $division = 'dapur';
        } elseif (str_contains($lower, 'kebersihan') || str_contains($lower, 'ro\'an') || str_contains($lower, 'sapu') || str_contains($lower, 'selokan')) {
            $division = 'kebersihan';
        } elseif (str_contains($lower, 'keamanan') || str_contains($lower, 'ronda') || str_contains($lower, 'pos') || str_contains($lower, 'jaga')) {
            $division = 'keamanan';
        }

        $target = 'Santri Putra & Putri';
        if (str_contains($lower, 'putri') || str_contains($lower, 'aisyah') || str_contains($lower, 'khadijah')) {
            $target = 'Santri Putri';
        } elseif (str_contains($lower, 'putra') || str_contains($lower, 'ali') || str_contains($lower, 'umar') || str_contains($lower, 'abu bakar')) {
            $target = 'Santri Putra';
        }

        // Extract time range e.g. 05:30 - 06:30 or 16.30
        $timeRange = '06:00 - 07:00 WIB';
        if (preg_match('/(\d{1,2}[:.]\d{2}\s*[-–]\s*\d{1,2}[:.]\d{2})/u', $rawText, $m)) {
            $timeRange = str_replace('.', ':', $m[1]) . ' WIB';
        } elseif (preg_match('/(\d{1,2}[:.]\d{2})/u', $rawText, $m)) {
            $timeRange = str_replace('.', ':', $m[1]) . ' WIB';
        }

        // Extract Kamar name if present
        $kamar = 'Kamar Terjadwal';
        if (preg_match('/kamar\s+([A-Za-z\s]+\d{0,2})/i', $rawText, $m)) {
            $kamar = 'Kamar ' . trim($m[1]);
        }

        // Extract day / frequency
        $frequency = 'Mingguan';
        foreach (['tiap hari', 'setiap hari', 'harian', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'ahad', 'minggu'] as $day) {
            if (str_contains($lower, $day)) {
                $frequency = ucfirst($day);
                break;
            }
        }

        $title = match ($division) {
            'dapur' => 'Piket Dapur & Konsumsi (' . $kamar . ')',
            'kebersihan' => 'Piket Kebersihan Asrama (' . $kamar . ')',
            'keamanan' => 'Jaga Pos Keamanan (' . $kamar . ')',
            default => 'Agenda Taklim & Pengajian Pondok',
        };

        return [
            'title' => $title,
            'division' => $division,
            'target_audience' => $target,
            'frequency' => $frequency,
            'time_range' => $timeRange,
            'kamar_assigned' => $kamar,
            'location' => $division === 'dapur' ? 'Komplek Dapur Pondok' : ($division === 'taklim' ? 'Masjid / Aula Utama' : 'Area Asrama Pondok'),
        ];
    }
}
