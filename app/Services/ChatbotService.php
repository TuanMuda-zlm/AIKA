<?php
declare(strict_types=1);

class ChatbotService
{
    public static function answerQuestion(array $studentUser, string $question): array
    {
        $pdo = db();
        $qLower = mb_strtolower(trim($question));
        $tokens = self::tokenize($qLower);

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

                $synthesized = self::synthesizeWithGemini($question, implode("\n", $contextLines));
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

            $synthesized = self::synthesizeWithGemini($question, implode("\n\n---\n\n", $contextBlocks));
            if ($synthesized['ok'] && str_contains(strtoupper($synthesized['text']), 'NOT_FOUND_IN_CORPUS')) {
                return [
                    'message' => 'Afwan Akhi/Ukhti, informasi mengenai pertanyaan tersebut belum tercantum dalam dokumen resmi atau jadwal pesantren yang aktif saat ini. Untuk mencegah kekeliruan hukum/aturan, silakan kirim tiket eskalasi agar ditindaklanjuti langsung oleh Pengurus Pondok.',
                    'topic' => 'eskalasi',
                    'matched_document_id' => null,
                    'matched_section_id' => null,
                    'confidence_score' => 0,
                    'answer_status' => 'not_found',
                    'suggest_category' => self::detectCategory($qLower),
                ];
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

        // 4. Not found in verified corpus -> Zero-Hallucination Refusal + Escalation Prompt
        return [
            'message' => 'Afwan Akhi/Ukhti, informasi mengenai pertanyaan tersebut belum tercantum dalam dokumen resmi atau jadwal pesantren yang aktif saat ini. Untuk mencegah kekeliruan hukum/aturan, silakan kirim tiket eskalasi agar ditindaklanjuti langsung oleh Pengurus Pondok.',
            'topic' => 'eskalasi',
            'matched_document_id' => null,
            'matched_section_id' => null,
            'confidence_score' => 0,
            'answer_status' => 'not_found',
            'suggest_category' => self::detectCategory($qLower),
        ];
    }

    private static function synthesizeWithGemini(string $question, string $context): array
    {
        if (!class_exists('GeminiClient') || !GeminiClient::isConfigured()) {
            return ['ok' => false, 'text' => ''];
        }

        $systemInstruction = implode("\n", [
            'Anda adalah AIKA (Asisten Informasi Kepesantrenan Al Barokah Yogyakarta).',
            'ATURAN MUTLAK (ZERO-HALLUCINATION):',
            '1. Jawablah HANYA berdasarkan kutipan dokumen resmi atau jadwal resmi yang diberikan di konteks.',
            '2. Gunakan bahasa Indonesia yang sopan, ringkas, dan jelas (boleh diawali Wa\'alaikumussalam wr. wb.).',
            '3. JANGAN mengarang jadwal, nominal biaya, sanksi, nama petugas, atau aturan yang tidak ada di konteks.',
            '4. Jika konteks membahas biaya atau pembayaran, sebutkan ketentuan yang tertera (misal mukim/non-mukim/Green Khumaira atau konfirmasi ke bendahara jika relevan).',
            '5. Jika informasi yang ditanyakan sama sekali tidak ada di konteks, balas HANYA dengan kata: NOT_FOUND_IN_CORPUS',
        ]);

        $prompt = "PERTANYAAN SANTRI:\n{$question}\n\nKONTEKS DOKUMEN RESMI:\n{$context}";
        $res = GeminiClient::generateText($prompt, $systemInstruction, [
            'temperature' => 0.15,
            'max_tokens' => 550,
        ]);

        if (!$res['ok']) {
            return ['ok' => false, 'text' => ''];
        }

        return ['ok' => true, 'text' => $res['text']];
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
