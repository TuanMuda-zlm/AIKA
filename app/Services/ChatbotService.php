<?php
declare(strict_types=1);

class ChatbotService
{
    public static function answerQuestion(array $studentUser, string $question): array
    {
        $pdo = db();
        $qLower = mb_strtolower(trim($question));
        $tokens = self::tokenize($qLower);

        // 0. Category A: Sapaan dan Percakapan Ringan (tanpa memerlukan Knowledge Base)
        if ($smallTalk = self::handleSmallTalk($question, $qLower)) {
            return $smallTalk;
        }

        // 1. Privacy Guard: Check if Santri asks about ANOTHER santri's billing/syahriah
        $isFinancialAsk = self::containsAny($qLower, ['tagihan', 'syahriah', 'spp', 'tunggakan', 'hutang', 'bayar', 'lunas', 'keringanan', 'cicil']);
        if ($isFinancialAsk) {
            $otherStudents = $pdo->prepare('SELECT id, code_id, name FROM users WHERE role = "santri" AND id != ?');
            $otherStudents->execute([(int) $studentUser['id']]);
            foreach ($otherStudents->fetchAll() as $other) {
                $otherNameParts = array_filter(
                    explode(' ', mb_strtolower((string) $other['name'])),
                    fn($w) => mb_strlen($w) >= 4 && !in_array($w, ['santri', 'ahmad', 'putra', 'putri'], true)
                );
                $mentionsOtherCode = str_contains($qLower, mb_strtolower((string) $other['code_id']));
                $mentionsOtherName = false;
                foreach ($otherNameParts as $part) {
                    if (str_contains($qLower, $part)) {
                        $mentionsOtherName = true;
                        break;
                    }
                }
                if ($mentionsOtherCode || $mentionsOtherName) {
                    return [
                        'message' => 'Afwan, demi menjaga adab dan kerahasiaan data keuangan santri (Hifzhul Amanah), AIKA tidak dapat menampilkan informasi tagihan milik santri lain. Anda hanya dapat memeriksa tagihan syahriah milik Anda pribadi (NIS ' . $studentUser['code_id'] . ').',
                        'topic' => 'privasi_finansial',
                        'matched_document_id' => null,
                        'matched_section_id' => null,
                        'confidence_score' => 100,
                        'answer_status' => 'financial_private',
                    ];
                }
            }

            // If asking for discount/keringanan
            if (self::containsAny($qLower, ['keringanan', 'cicil', 'musibah', 'diskon', 'tunda'])) {
                return [
                    'message' => 'Afwan Akhi/Ukhti, pengajuan keringanan atau penjadwalan ulang syahriah bersifat privat dan membutuhkan kebijaksanaan Bendahara Pondok (Ust. Hanif). AIKA tidak berwenang menyetujui keringanan otomatis. Silakan ajukan tiket privat ke Bendahara melalui tombol di bawah.',
                    'topic' => 'syahriah',
                    'matched_document_id' => null,
                    'matched_section_id' => null,
                    'confidence_score' => 0,
                    'answer_status' => 'not_found',
                    'suggest_category' => 'finansial',
                ];
            }

            // Distinguish personal billing check vs general syahriah/biaya policy question
            $isGeneralPolicyAsk = self::containsAny($qLower, [
                'berapa biaya', 'ketentuan', 'mukim', 'non-mukim', 'non mukim', 'green khumaira',
                'pendaftaran', 'santri baru', 'uang pangkal', 'pembangunan', 'cara bayar',
                'cara pembayaran', 'rekening', 'brosur', 'putra', 'putri',
            ]);
            $isPersonalBillingAsk = self::containsAny($qLower, [
                'saya', 'aku', 'pribadi', 'diri', 'cek tagihan', 'status', 'sudah lunas',
                'belum bayar', 'tunggakan', 'jatuh tempo', 'tagihan',
            ]);

            if ($isPersonalBillingAsk && !$isGeneralPolicyAsk) {
                // Return own billing record
                $billStmt = $pdo->prepare('SELECT * FROM billing_records WHERE student_user_id = ? ORDER BY id DESC LIMIT 1');
                $billStmt->execute([(int) $studentUser['id']]);
                $bill = $billStmt->fetch();

                $secStmt = $pdo->query("
                    SELECT ds.id AS sec_id, kd.id AS doc_id
                    FROM document_sections ds
                    INNER JOIN knowledge_documents kd ON ds.document_id = kd.id
                    WHERE kd.status = 'active'
                      AND (ds.keywords LIKE '%syahriah%' OR ds.full_text LIKE '%syahriah%')
                    ORDER BY kd.id DESC, ds.id ASC
                    LIMIT 1
                ");
                $billRef = $secStmt->fetch();
                $billDocId = $billRef ? (int) $billRef['doc_id'] : null;
                $secId = $billRef ? (int) $billRef['sec_id'] : null;

                if ($billDocId !== null) {
                    $pdo->prepare('UPDATE knowledge_documents SET citation_count = citation_count + 1 WHERE id = ?')->execute([$billDocId]);
                }

                if (!$bill) {
                    return [
                        'message' => 'Saat ini belum ada catatan tagihan syahriah aktif atas nama ' . $studentUser['name'] . ' (NIS ' . $studentUser['code_id'] . '). Untuk klarifikasi lebih lanjut silakan hubungi Bendahara Pondok.',
                        'topic' => 'syahriah',
                        'matched_document_id' => $billDocId,
                        'matched_section_id' => $secId,
                        'confidence_score' => 95,
                        'answer_status' => 'verified',
                    ];
                }

                $nominal = $bill['amount'] !== null ? rupiah($bill['amount']) : 'Belum ditetapkan (data sedang dilengkapi Bendahara)';
                $tempo = $bill['due_date'] ? tgl_indo((string) $bill['due_date']) : 'Belum ditentukan';
                $msg = sprintf(
                    'Berikut ringkasan syahriah pribadi Anda (%s • NIS %s): Jenis: %s (%s), Nominal: %s, Jatuh Tempo: %s, Status Pembukuan: %s. Untuk konfirmasi atau tata cara pembayaran resmi, silakan hubungi Bendahara Pondok.',
                    $studentUser['name'],
                    $studentUser['code_id'],
                    $bill['billing_type'],
                    $bill['period'],
                    $nominal,
                    $tempo,
                    $bill['payment_status']
                );

                return [
                    'message' => $msg,
                    'topic' => 'syahriah',
                    'matched_document_id' => $billDocId,
                    'matched_section_id' => $secId,
                    'confidence_score' => 99,
                    'answer_status' => 'verified',
                ];
            }
        }

        // 2. Search Active Schedule Entries if asking about schedule/piket/taklim
        $isScheduleQuery = self::containsAny($qLower, ['jadwal', 'piket', 'taklim', 'ngaji', 'pengajian', 'dapur', 'kebersihan', 'selokan', 'ronda', 'keamanan', 'fathul qorib', 'riyadhus', 'akhlak', 'mujahadah', 'sewelasan', 'selapanan', 'madrasah', 'diniyah', 'subuh', 'maghrib']);
        if ($isScheduleQuery) {
            $schedStmt = $pdo->query("SELECT s.*, d.title AS doc_title, d.id AS active_doc_id FROM schedule_entries s INNER JOIN knowledge_documents d ON s.source_document_id = d.id AND d.status = 'active' WHERE s.sync_status = 'indexed'");
            $schedules = $schedStmt->fetchAll();

            $scoredScheds = [];
            foreach ($schedules as $s) {
                $haystack = mb_strtolower($s['title'] . ' ' . ($s['subtitle'] ?? '') . ' ' . $s['division'] . ' ' . $s['frequency'] . ' ' . $s['location'] . ' ' . ($s['kamar_assigned'] ?? '') . ' ' . $s['target_audience']);
                $score = 0;
                foreach ($tokens as $tok) {
                    if (str_contains($haystack, $tok)) {
                        $score += 2;
                    }
                }
                if ($score >= 2) {
                    $s['_score'] = $score;
                    $scoredScheds[] = $s;
                }
            }

            usort($scoredScheds, static fn(array $a, array $b): int => $b['_score'] <=> $a['_score']);
            $bestSched = $scoredScheds[0] ?? null;

            if ($bestSched) {
                $pdo->prepare('UPDATE schedule_entries SET citation_count = citation_count + 1 WHERE id = ?')->execute([(int) $bestSched['id']]);
                $docId = (int) $bestSched['active_doc_id'];
                $secLookup = $pdo->prepare('SELECT id FROM document_sections WHERE document_id = ? LIMIT 1');
                $secLookup->execute([$docId]);
                $secId = $secLookup->fetchColumn() ?: null;

                $topScheds = array_slice($scoredScheds, 0, 4);
                $contextLines = [];
                foreach ($topScheds as $sc) {
                    $contextLines[] = sprintf(
                        '- [%s] %s (%s): %s | Jam: %s | Lokasi: %s | PJ: %s | Sumber: %s',
                        $sc['schedule_code'],
                        $sc['title'],
                        $sc['subtitle'] ?? '',
                        $sc['frequency'],
                        $sc['time_range'],
                        $sc['location'],
                        $sc['kamar_assigned'] ?: $sc['pic_name'],
                        $sc['doc_title']
                    );
                }

                $fallbackMsg = sprintf(
                    'Wa\'alaikumussalam wr. wb. Berdasarkan jadwal resmi Pondok Pesantren Al Barokah: "%s" dilaksanakan %s pukul %s di %s. Penanggung jawab: %s (%s).',
                    $bestSched['title'],
                    $bestSched['frequency'],
                    $bestSched['time_range'],
                    $bestSched['location'],
                    $bestSched['kamar_assigned'] ?: $bestSched['pic_name'],
                    $bestSched['pic_name']
                );

                $history = self::getRecentHistory($pdo, (int) $studentUser['id'], 6);
                $synthesized = self::synthesizeWithGemini($question, implode("\n", $contextLines), $history);
                if ($synthesized['ok'] && str_contains(strtoupper($synthesized['text']), 'NOT_FOUND_IN_CORPUS')) {
                    return self::refusalResponse($qLower);
                }
                $finalMsg = $synthesized['ok'] ? $synthesized['text'] : $fallbackMsg;

                return [
                    'message' => $finalMsg,
                    'topic' => 'jadwal',
                    'matched_document_id' => $docId,
                    'matched_section_id' => $secId ? (int) $secId : null,
                    'confidence_score' => min(99, 85 + ($bestSched['_score'] * 3)),
                    'answer_status' => 'verified',
                    'ai_provider' => $synthesized['ok'] ? 'gemini' : 'fallback',
                ];
            }
        }

        // 3. Search ONLY active document_sections (Zero-Hallucination Corpus)
        $secSql = "
            SELECT ds.*, kd.title AS doc_title, kd.version, kd.effective_date
            FROM document_sections ds
            INNER JOIN knowledge_documents kd ON ds.document_id = kd.id
            WHERE kd.status = 'active'
        ";
        $sections = $pdo->query($secSql)->fetchAll();

        $scoredSections = [];
        foreach ($sections as $sec) {
            $kwLower = mb_strtolower((string) $sec['keywords']);
            $titleLower = mb_strtolower((string) $sec['section_title']);
            $bodyLower = mb_strtolower((string) $sec['content_excerpt'] . ' ' . (string) $sec['full_text']);
            $score = 0;
            $matchedTokens = 0;
            foreach ($tokens as $tok) {
                if (str_contains($kwLower, $tok)) {
                    $score += 3;
                    $matchedTokens++;
                } elseif (str_contains($titleLower, $tok)) {
                    $score += 2;
                    $matchedTokens++;
                } elseif (str_contains($bodyLower, $tok)) {
                    $score += 1;
                    $matchedTokens++;
                }
            }
            if ($qLower !== '' && mb_strlen($qLower) >= 5 && str_contains($bodyLower, $qLower)) {
                $score += 3;
            }
            if ($score > 0) {
                $sec['_score'] = $score;
                $sec['_matched'] = $matchedTokens;
                $scoredSections[] = $sec;
            }
        }

        usort($scoredSections, static fn(array $a, array $b): int => $b['_score'] <=> $a['_score']);
        $bestSec = $scoredSections[0] ?? null;
        $bestScore = $bestSec ? (int) $bestSec['_score'] : 0;
        $bestMatchedTokens = $bestSec ? (int) $bestSec['_matched'] : 0;

        $minThreshold = (count($tokens) > 0 && count($tokens) <= 2 && $bestMatchedTokens === count($tokens)) ? 2 : 3;
        if ($bestSec && $bestScore >= $minThreshold) {
            $topSections = array_slice($scoredSections, 0, 3);
            $contextBlocks = [];
            foreach ($topSections as $idx => $s) {
                $contextBlocks[] = sprintf(
                    "[Kutipan %d | Dokumen: %s v%s | Bagian: %s]\n%s",
                    $idx + 1,
                    $s['doc_title'],
                    $s['version'],
                    $s['chapter_ref'],
                    $s['full_text'] !== '' ? $s['full_text'] : $s['content_excerpt']
                );
            }

            $history = self::getRecentHistory($pdo, (int) $studentUser['id'], 6);
            $synthesized = self::synthesizeWithGemini($question, implode("\n\n---\n\n", $contextBlocks), $history);
            if ($synthesized['ok'] && preg_match('/NOT_\s*FOUND_IN_CORPUS/i', $synthesized['text'])) {
                return self::refusalResponse($qLower);
            }

            $pdo->prepare('UPDATE knowledge_documents SET citation_count = citation_count + 1 WHERE id = ?')->execute([(int) $bestSec['document_id']]);
            return [
                'message' => $synthesized['ok'] ? $synthesized['text'] : (string) $bestSec['content_excerpt'],
                'topic' => 'sop',
                'matched_document_id' => (int) $bestSec['document_id'],
                'matched_section_id' => (int) $bestSec['id'],
                'confidence_score' => min(99, 86 + ($bestScore * 2)),
                'answer_status' => 'verified',
                'ai_provider' => $synthesized['ok'] ? 'gemini' : 'fallback',
            ];
        }

        // 4. Category C: Not found in verified corpus -> Zero-Hallucination Refusal
        return self::refusalResponse($qLower);
    }

    private static function refusalResponse(string $qLower): array
    {
        $isPondokTopic = self::containsAny($qLower, [
            'pondok', 'pesantren', 'al-barokah', 'al barokah', 'santri', 'kamar', 'asrama',
            'ustadz', 'ustazah', 'pengurus', 'lurah', 'sekretaris', 'bendahara', 'kyai', 'pengasuh',
            'syahriah', 'spp', 'tagihan', 'bayar', 'izin', 'pulang', 'piket', 'jadwal', 'taklim',
            'ngaji', 'kitab', 'madrasah', 'diniyah', 'mujahadah', 'sewelasan', 'selapanan',
            'sop', 'aturan', 'peraturan', 'kode etik', 'sanksi', 'takziran', 'aula', 'sarpras',
            'sound', 'proyektor', 'ekskul', 'pendaftaran', 'mukim', 'keamanan', 'hp', 'laptop',
        ]);

        $refusalMsg = $isPondokTopic
            ? 'Maaf, kami belum menemukan informasi resmi yang relevan untuk menjawab pertanyaan tersebut. Silakan hubungi pengurus terkait agar mendapatkan informasi yang tepat.'
            : 'Maaf, AIKA hanya dapat membantu menjawab pertanyaan seputar informasi dan administrasi Pondok Pesantren Al-Barokah berdasarkan sumber resmi yang tersedia.';

        return [
            'message' => $refusalMsg,
            'topic' => 'eskalasi',
            'matched_document_id' => null,
            'matched_section_id' => null,
            'confidence_score' => 0,
            'answer_status' => 'not_found',
            'suggest_category' => self::detectCategory($qLower),
        ];
    }

    private static function handleSmallTalk(string $question, string $qLower): ?array
    {
        $clean = trim((string) preg_replace('/[^\p{L}\p{N}\s\']/u', ' ', $qLower));
        $clean = trim((string) preg_replace('/\s+/', ' ', $clean));
        if ($clean === '') {
            return null;
        }

        // If the message contains pondok factual keywords, do NOT treat as small talk
        if (self::containsAny($clean, ['jadwal', 'piket', 'syahriah', 'tagihan', 'bayar', 'izin', 'sanksi', 'aturan', 'sop', 'kode etik', 'biaya', 'pendaftaran', 'ngaji', 'taklim', 'madrasah'])) {
            return null;
        }

        $greetings = [
            'hai' => 'Halo! Selamat datang di AIKA (Asisten Informasi Al-Barokah). Ada yang bisa saya bantu?',
            'halo' => 'Halo! Selamat datang di AIKA (Asisten Informasi Al-Barokah). Ada yang bisa saya bantu?',
            'hi' => 'Halo! Selamat datang di AIKA (Asisten Informasi Al-Barokah). Ada yang bisa saya bantu?',
            'hello' => 'Halo! Selamat datang di AIKA (Asisten Informasi Al-Barokah). Ada yang bisa saya bantu?',
            'assalamualaikum' => 'Wa\'alaikumussalam warahmatullahi wabarakatuh. Ada yang bisa AIKA bantu?',
            'assalamu\'alaikum' => 'Wa\'alaikumussalam warahmatullahi wabarakatuh. Ada yang bisa AIKA bantu?',
            'assalamu alaikum' => 'Wa\'alaikumussalam warahmatullahi wabarakatuh. Ada yang bisa AIKA bantu?',
            'terima kasih' => 'Sama-sama. Semoga informasi yang diberikan bermanfaat.',
            'makasih' => 'Sama-sama. Semoga informasi yang diberikan bermanfaat.',
            'syukron' => 'Waiyyakum. Semoga informasi yang diberikan bermanfaat.',
            'selamat pagi' => 'Selamat pagi! Semoga aktivitas hari ini berjalan lancar.',
            'selamat siang' => 'Selamat siang! Ada yang bisa AIKA bantu hari ini?',
            'selamat sore' => 'Selamat sore! Ada yang bisa AIKA bantu hari ini?',
            'selamat malam' => 'Selamat malam! Ada yang bisa AIKA bantu?',
            'apa kabar' => 'Alhamdulillah baik! Ada informasi Pondok Pesantren Al-Barokah yang ingin Anda tanyakan?',
        ];

        $matchedFallback = null;
        foreach ($greetings as $phrase => $reply) {
            if ($clean === $phrase || str_starts_with($clean, $phrase . ' ') && str_word_count($clean) <= 5) {
                $matchedFallback = $reply;
                break;
            }
        }

        if ($matchedFallback === null) {
            return null;
        }

        return [
            'message' => $matchedFallback,
            'topic' => 'sapaan',
            'matched_document_id' => null,
            'matched_section_id' => null,
            'confidence_score' => 100,
            'answer_status' => 'verified',
            'ai_provider' => 'deterministic',
        ];
    }

    private static function getSystemInstruction(): string
    {
        return implode("\n", [
            'Kamu adalah AIKA (Asisten Informasi Al-Barokah), asisten informasi resmi Pondok Pesantren Al-Barokah Yogyakarta.',
            'Tugas utamamu adalah membantu santri dan pengurus memperoleh informasi berdasarkan Knowledge Base dan database resmi yang diberikan oleh sistem.',
            'Prioritaskan sumber informasi resmi. Jangan menggunakan pengetahuan umum model sebagai pengganti informasi pondok.',
            'Jawablah pertanyaan hanya apabila konteks yang diberikan memiliki informasi yang cukup dan relevan.',
            'Jika informasi tidak tersedia, tidak lengkap, atau tidak dapat diverifikasi, sampaikan bahwa informasi belum ditemukan dan arahkan pengguna kepada pengurus.',
            'Kamu boleh merespons sapaan sederhana, salam, dan ucapan terima kasih secara natural tanpa memerlukan dokumen Knowledge Base.',
            'Jangan pernah membuat peraturan, jadwal, nominal pembayaran, nama petugas, atau kebijakan pondok berdasarkan asumsi.',
            'Gunakan bahasa Indonesia yang sopan, ramah, ringkas, dan mudah dipahami.',
        ]);
    }

    private static function getRecentHistory(PDO $pdo, int $userId, int $limit = 6): array
    {
        if ($userId <= 0) {
            return [];
        }
        $stmt = $pdo->prepare("
            SELECT sender_type, message
            FROM chat_conversations
            WHERE user_id = ?
              AND sender_type IN ('santri', 'aika')
              AND answer_status NOT IN ('error', 'financial_private')
            ORDER BY id DESC
            LIMIT " . max(1, min(10, $limit))
        );
        $stmt->execute([$userId]);
        $rows = array_reverse($stmt->fetchAll());

        // Exclude the just-inserted identical latest user message to avoid duplication
        $history = [];
        foreach ($rows as $r) {
            $history[] = [
                'role' => $r['sender_type'] === 'aika' ? 'model' : 'user',
                'text' => mb_substr((string) $r['message'], 0, 1200),
            ];
        }
        if (!empty($history) && $history[count($history) - 1]['role'] === 'user') {
            array_pop($history);
        }
        return $history;
    }

    private static function synthesizeWithGemini(string $question, string $context, array $history = []): array
    {
        if (!class_exists('GeminiClient') || !GeminiClient::isConfigured()) {
            return ['ok' => false, 'text' => '', 'truncated' => false, 'finish_reason' => ''];
        }

        $systemInstruction = self::getSystemInstruction() . "\n\nJika informasi yang ditanyakan sama sekali tidak ada di konteks, balas HANYA dengan kata: NOT_FOUND_IN_CORPUS";

        $prompt = "PERTANYAAN SANTRI:\n{$question}\n\nKONTEKS DOKUMEN RESMI:\n{$context}";
        $initialMaxTokens = max(1024, (int) env('GEMINI_MAX_OUTPUT_TOKENS', '2048'));

        $res = GeminiClient::generateText($prompt, $systemInstruction, [
            'temperature' => 0.15,
            'max_tokens' => $initialMaxTokens,
            'history' => $history,
        ]);

        // Safe single retry with higher token budget if truncated by MAX_TOKENS
        if ($res['ok'] && !empty($res['truncated'])) {
            $retryRes = GeminiClient::generateText($prompt, $systemInstruction, [
                'temperature' => 0.15,
                'max_tokens' => max(4096, $initialMaxTokens * 2),
                'history' => $history,
            ]);
            if ($retryRes['ok']) {
                $res = $retryRes;
            }
        }

        if (!$res['ok']) {
            return ['ok' => false, 'text' => '', 'truncated' => false, 'finish_reason' => $res['finish_reason'] ?? ''];
        }

        $text = $res['text'];
        $truncated = !empty($res['truncated']);
        if ($truncated) {
            $text .= "\n\n*(Catatan: respons mencapai batas panjang maksimum dari server AI. Silakan tanyakan bagian tertentu agar lebih ringkas dan lengkap.)*";
        }

        return [
            'ok' => true,
            'text' => $text,
            'truncated' => $truncated,
            'finish_reason' => $res['finish_reason'] ?? 'STOP',
        ];
    }

    private static function tokenize(string $text): array
    {
        $stopWords = ['yang', 'dan', 'atau', 'untuk', 'jika', 'bila', 'kapan', 'bagaimana', 'apakah', 'boleh', 'cara', 'ada', 'dari', 'ke', 'di', 'ini', 'itu', 'saya', 'kami', 'ustadz', 'pondok', 'santri', 'al', 'barokah', 'tolong', 'mohon', 'info', 'tanya', 'apa', 'saja'];
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $parts = preg_split('/\s+/', trim($clean)) ?: [];
        $out = [];
        foreach ($parts as $w) {
            if (mb_strlen($w) >= 3 && !in_array($w, $stopWords, true)) {
                $out[] = $w;
            }
        }
        return array_values(array_unique($out));
    }

    private static function containsAny(string $text, array $needles): bool
    {
        foreach ($needles as $n) {
            if (str_contains($text, $n)) {
                return true;
            }
        }
        return false;
    }

    private static function detectCategory(string $text): string
    {
        if (self::containsAny($text, ['sound', 'aula', 'proyektor', 'pinjam', 'sewa', 'fasilitas', 'sarpras', 'lapangan'])) {
            return 'sarpras';
        }
        if (self::containsAny($text, ['izin', 'pulang', 'takziah', 'dispensasi', 'keluar'])) {
            return 'perizinan';
        }
        if (self::containsAny($text, ['piket', 'jadwal', 'taklim', 'tukar'])) {
            return 'piket';
        }
        if (self::containsAny($text, ['syahriah', 'uang', 'bayar', 'tagihan', 'biaya'])) {
            return 'finansial';
        }
        return 'lainnya';
    }
}
