<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class ChatbotController extends Controller
{
    /**
     * Mức phí phạt quá hạn chuẩn của thư viện (5.000 VNĐ / ngày).
     */
    protected int $finePerDay = 5000;

    /**
     * Thời hạn mượn tiêu chuẩn (14 ngày).
     */
    protected int $borrowDays = 14;

    /**
     * Hiển thị trang chat độc lập
     */
    public function index()
    {
        return view('chatbot');
    }

    /**
     * Nhận câu hỏi, gọi Gemini, trả JSON
     */
    public function send(Request $request, GeminiService $gemini): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'reply' => 'Bạn chỉ có thể sài khi đăng nhập',
                'message' => 'Bạn chỉ có thể sài khi đăng nhập',
            ], 401);
        }

        $data = $request->validate([
            'message' => 'required|string|max:1000',
        ], [
            'message.required' => 'Bạn chưa nhập câu hỏi.',
            'message.max' => 'Câu hỏi tối đa 1000 ký tự.',
        ]);

        $history = session('chat_history', []);
        $relevantBooks = $this->searchRelevantBooks($data['message']);
        $booksContext = $this->getBooksSummaryContext($relevantBooks);

        try {
            $reply = $gemini->chat($history, $data['message'], $booksContext, $relevantBooks);
        } catch (RuntimeException $e) {
            return response()->json(['reply' => $e->getMessage()], 503);
        }

        // Chỉ lưu lịch sử khi gọi thành công; giữ 10 lượt gần nhất cho nhẹ
        $history[] = ['role' => 'user', 'text' => $data['message']];
        $history[] = ['role' => 'model', 'text' => $reply];
        session(['chat_history' => array_slice($history, -10)]);

        return response()->json([
            'reply' => $reply,
            'message' => $reply,
            'suggested_books' => $relevantBooks,
        ]);
    }

    /**
     * Xóa lịch sử, bắt đầu hội thoại mới
     */
    public function reset(): JsonResponse
    {
        session()->forget('chat_history');

        return response()->json(['ok' => true]);
    }

    /**
     * Xóa lịch sử hội thoại của Chatbot Widget (route chatbot.clear).
     */
    public function clearHistory(Request $request): JsonResponse
    {
        $request->session()->forget(['chatbot_history', 'chat_history']);

        return response()->json([
            'success' => true,
            'ok' => true,
            'message' => 'Lịch sử hội thoại đã được làm mới thành công.',
        ]);
    }

    /**
     * Tiếp nhận và xử lý tin nhắn từ độc giả gửi đến Trợ lý AI TIỂU ĐỘI 2P.
     */
    public function handle(Request $request): JsonResponse
    {
        return $this->sendMessage($request);
    }

    /**
     * Phương thức chính xử lý gửi tin nhắn & sinh câu trả lời AI.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        // Bắt buộc đăng nhập để sử dụng Chatbot
        if (! Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn chỉ có thể sài khi đăng nhập',
            ], 401);
        }

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $userMessage = trim($validated['message']);

        // KIỂM TRA HẠN MỨC AI CHATBOT: Standard (10 tin nhắn/ngày) vs Scholar VIP (Không giới hạn)
        $user = $request->user() ?: Auth::user();
        $isVip = $user ? $user->isVip() : false;
        if (! $isVip) {
            $identifier = $user ? "user_{$user->id}" : 'session_'.$request->session()->getId();
            $cacheKey = 'chatbot_daily_usage_'.$identifier.'_'.date('Y_m_d');
            $currentUsage = (int) cache()->get($cacheKey, 0);

            if ($currentUsage >= 10) {
                return response()->json([
                    'success' => false,
                    'limit_reached' => true,
                    'upgrade_suggested' => true,
                    'upgrade_url' => route('membership.index'),
                    'reply' => "⚠️ **Thông báo hạn mức:** Bạn đã sử dụng hết 10 lượt hỏi AI miễn phí trong ngày hôm nay của gói Standard Member.\n\nHãy nâng cấp lên gói **[👑 Scholar VIP]** (chỉ 49.000đ/tháng) để trò chuyện và tra cứu sách KHÔNG GIỚI HẠN cùng Trợ lý Thủ thư ảo!",
                    'source' => 'limit_notice',
                ]);
            }

            cache()->put($cacheKey, $currentUsage + 1, now()->endOfDay());
        }

        // 1. TRUY VẤN CƠ SỞ DỮ LIỆU SÁCH THEO CÂU HỎI (DYNAMIC RAG)
        $relevantBooks = $this->searchRelevantBooks($userMessage);
        $booksSummary = $this->getBooksSummaryContext($relevantBooks);

        // 2. LẤY LỊCH SỬ HỘI THOẠI TỪ SESSION (Multi-turn chat)
        $history = $request->session()->get('chatbot_history', []);

        $apiKey = config('services.gemini.key') ?: config('services.gemini.api_key');
        $model = config('services.gemini.model') ?: 'gemini-flash-lite-latest';

        $aiReply = null;
        $source = 'local_fallback';

        // 3. GỌI API GOOGLE GEMINI NẾU CÓ CẤU HÌNH API KEY
        if (! empty($apiKey)) {
            try {
                $aiReply = $this->callGeminiApi($userMessage, $history, $booksSummary, $apiKey, $model);
                if (! empty($aiReply)) {
                    $source = 'gemini';
                }
            } catch (\Throwable $e) {
                Log::warning('Lỗi kết nối Gemini API trong ChatbotController: '.$e->getMessage());
                // Khi lỗi API hoặc quá quota, kích hoạt phản hồi mượt mà
                $aiReply = null;
            }
        }

        // 4. BỘ PHẢN HỒI DỰ PHÒNG NỘI BỘ KHI KHÔNG CÓ API HOẶC LỖI MẠNG
        if (empty($aiReply)) {
            $fallbackReply = $this->generateSmartFallbackReply($userMessage, $relevantBooks);
            if (! empty($apiKey) && $fallbackReply !== GeminiService::OUT_OF_SCOPE_REFUSAL && $relevantBooks->isEmpty()) {
                // Có API key nhưng gọi lỗi (hết quota, timeout hoặc mất mạng) với câu hỏi trong phạm vi và không có sách khớp
                $aiReply = $this->generateNetworkErrorFallback($userMessage);
            } else {
                $aiReply = $fallbackReply;
            }
        }

        // 5. CẬP NHẬT LỊCH SỬ HỘI THOẠI VÀO SESSION (Lưu 6-8 lượt gần nhất)
        $history[] = ['role' => 'user', 'text' => $userMessage];
        $history[] = ['role' => 'model', 'text' => $aiReply];

        if (count($history) > 8) {
            $history = array_slice($history, -8);
        }
        $request->session()->put('chatbot_history', $history);

        return response()->json([
            'success' => true,
            'message' => $aiReply,
            'reply' => $aiReply, // Hỗ trợ backward compatibility
            'source' => $source,
            'suggested_books' => $relevantBooks,
        ]);
    }

    /**
     * Kiểm tra xem người dùng có thực sự đang muốn tìm hoặc gợi ý sách hay không.
     */
    protected function wantsBookSuggestion(string $message): bool
    {
        $clean = mb_strtolower(trim($message), 'UTF-8');

        // Nếu đang hỏi về tính năng hệ thống / quy trình mượn-trả / tài khoản / ví / VIP -> không gợi ý sách
        $isSystemOrSupportQuery = preg_match(
            '/(^(xin )?chào|hello|hi\b|cảm ơn|thanks|đăng nhập|đăng ký|mật khẩu|tài khoản|nạp tiền|vietqr|ví điện tử|số dư|scholar vip|gói vip|nâng cấp|gia hạn|điểm danh|nhiệm vụ|bảng phong thần|đua top|phí phạt|quá hạn|thủ thư|liên hệ|giờ mở cửa|hướng dẫn|cách mượn|cách trả|làm sao để mượn|quy định|giỏ sách|mượn trả|mượn \/ trả|trả sách)/u',
            $clean
        ) === 1;

        if ($isSystemOrSupportQuery && preg_match('/(gợi ý|đề xuất|tìm sách|sách hay|sách nào|cuốn nào)/u', $clean) !== 1) {
            return false;
        }

        // Chỉ bung danh sách sách gợi ý khi độc giả thực sự muốn gợi ý / tìm sách / hỏi sách theo tâm trạng
        return preg_match(
            '/(gợi ý|đề xuất|giới thiệu sách|tìm sách|tìm cuốn|tìm quyển|sách hay|sách nào|cuốn nào|quyển nào|có sách nào|có cuốn nào|nên đọc|muốn đọc|đọc gì|chữa lành tâm trạng|tiếp thêm động lực|sách theo chủ đề|buồn|stress|áp lực|cô đơn|chữa lành|mệt mỏi|thất tình|chán nản)/u',
            $clean
        ) === 1;
    }

    /**
     * Tìm kiếm sách thực tế từ Database dựa vào câu hỏi của người dùng và cảm xúc / tâm trạng để gợi ý và hỗ trợ thuê/mượn.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function searchRelevantBooks(string $message): Collection
    {
        if (! $this->wantsBookSuggestion($message)) {
            return collect();
        }

        $raw = trim($message);
        $clean = mb_strtolower($raw, 'UTF-8');

        // 1. Tách và chuẩn hóa cụm từ tìm kiếm để tra cứu tên sách trong database
        $stopPhrases = [
            'thư viện có sách nào về', 'thư viện có sách', 'thư viện có cuốn', 'thư viện có quyển', 'thư viện có',
            'có sách nào về', 'có sách nào', 'có cuốn nào về', 'có cuốn nào', 'có quyển nào về', 'có quyển nào',
            'cho tôi hỏi cuốn', 'cho tôi hỏi sách', 'cho tôi hỏi', 'cho mình hỏi',
            'tìm sách về', 'tìm cuốn sách', 'tìm sách', 'tìm cuốn', 'tìm quyển',
            'gợi ý sách về', 'gợi ý sách', 'gợi ý cuốn', 'gợi ý cho tôi',
            'tôi muốn đọc sách', 'tôi muốn đọc cuốn', 'tôi muốn đọc', 'muốn đọc sách', 'muốn mượn sách', 'muốn thuê sách',
            'cuốn sách', 'quyển sách', 'tác phẩm', 'tập sách',
            'thông tin về sách', 'thông tin sách', 'thông tin cuốn', 'thông tin về',
            'nội dung cuốn', 'nội dung sách',
            'không bạn', 'không nhỉ', 'không ạ', 'không vậy', 'được không',
            'bạn ơi', 'ad ơi', 'thủ thư ơi', 'xin chào',
        ];

        $stripped = $clean;
        foreach ($stopPhrases as $sp) {
            $stripped = str_replace($sp, ' ', $stripped);
        }
        $stripped = trim(preg_replace('/\s+/u', ' ', $stripped));

        $matchedBooks = collect();

        // ƯU TIÊN 1: TÌM ĐÍCH DANH TÊN SÁCH HOẶC TÁC GIẢ TRONG TOÀN BỘ CSDL
        if (! empty($stripped) && mb_strlen($stripped) >= 2) {
            $titleMatches = Book::with('category')
                ->where(function ($q) use ($stripped, $raw) {
                    $q->where('title', 'like', "%{$stripped}%")
                        ->orWhere('title', 'like', "%{$raw}%")
                        ->orWhere('author', 'like', "%{$stripped}%")
                        ->orWhere('author', 'like', "%{$raw}%");
                })
                ->orderByRaw('CASE 
                    WHEN title = ? THEN 0
                    WHEN title LIKE ? THEN 1
                    WHEN title LIKE ? THEN 2
                    WHEN author LIKE ? THEN 3
                    ELSE 4 END', [$stripped, "{$stripped}%", "%{$stripped}%", "%{$stripped}%"])
                ->latest('id')
                ->take(4)
                ->get();

            if ($titleMatches->isNotEmpty()) {
                $matchedBooks = $titleMatches;
            }
        }

        // ƯU TIÊN 2: NẾU CHƯA THẤY, TRA CỨU THEO TÂM TRẠNG / CẢM XÚC (BIBLIOTHERAPY)
        if ($matchedBooks->isEmpty()) {
            $hasEmotionIntent = preg_match('/(buồn|vui|mệt|stress|áp lực|cô đơn|thất bại|bế tắc|lo âu|lo lắng|trầm cảm|chán nản|chữa lành|động lực|cảm hứng|bình yên|thư giãn|hạnh phúc|tâm sự|khủng hoảng|cảm xúc|tâm trạng|thất tình|kiệt sức|chông chênh|tuyệt vọng)/u', $clean) === 1;

            if ($hasEmotionIntent) {
                $query = Book::with('category');
                $isStressOrSad = preg_match('/(buồn|mệt|stress|áp lực|cô đơn|thất vọng|bế tắc|lo âu|lo lắng|trầm cảm|chán nản|thất tình|kiệt sức|chông chênh|tuyệt vọng)/u', $clean) === 1;
                $isLackingMotivation = preg_match('/(động lực|cảm hứng|thất bại|mất phương hướng|bế tắc|bứt phá|vươn lên|thành công|tư duy)/u', $clean) === 1;

                if ($isStressOrSad) {
                    $query->where(function ($q) {
                        $q->whereHas('category', function ($cq) {
                            $cq->whereIn('name', ['Tâm lý học', 'Kỹ năng sống', 'Văn học', 'Tiểu thuyết']);
                        })->orWhere(function ($sq) {
                            $sq->where('title', 'like', '%tâm lý%')
                                ->orWhere('title', 'like', '%sống%')
                                ->orWhere('title', 'like', '%bình yên%')
                                ->orWhere('title', 'like', '%hạnh phúc%')
                                ->orWhere('title', 'like', '%yêu thương%')
                                ->orWhere('description', 'like', '%chữa lành%')
                                ->orWhere('description', 'like', '%tâm hồn%');
                        });
                    });
                } elseif ($isLackingMotivation) {
                    $query->where(function ($q) {
                        $q->whereHas('category', function ($cq) {
                            $cq->whereIn('name', ['Kỹ năng sống', 'Kinh tế', 'Kinh doanh']);
                        })->orWhere(function ($sq) {
                            $sq->where('title', 'like', '%thành công%')
                                ->orWhere('title', 'like', '%tư duy%')
                                ->orWhere('title', 'like', '%thói quen%')
                                ->orWhere('title', 'like', '%động lực%')
                                ->orWhere('description', 'like', '%cảm hứng%');
                        });
                    });
                } else {
                    $query->whereHas('category', function ($cq) {
                        $cq->whereIn('name', ['Tiểu thuyết', 'Văn học', 'Truyện Anime', 'Khoa học']);
                    });
                }

                $matchedBooks = $query->latest('id')->take(4)->get();
            }
        }

        // ƯU TIÊN 3: TRA CỨU THEO TỪ KHÓA CHUYÊN NGÀNH / THỂ LOẠI / MÔ TẢ
        if ($matchedBooks->isEmpty()) {
            $stopWords = ['có', 'sách', 'nào', 'về', 'không', 'cho', 'tôi', 'hỏi', 'tìm', 'các', 'những', 'cuốn', 'quyển', 'thư', 'viện', 'hãy', 'gợi', 'ý', 'một', 'vài', 'muốn', 'đọc', 'thuê', 'mượn', 'nhé', 'ạ', 'với', 'ở', 'đây', 'của', 'là'];
            $rawWords = preg_split('/[\s,\.\?\!\:\;]+/u', $clean);
            $words = array_values(array_filter($rawWords, fn ($w) => mb_strlen($w) >= 2 && ! in_array($w, $stopWords, true)));

            if (! empty($words)) {
                $query = Book::with('category');
                $query->where(function ($q) use ($words) {
                    foreach ($words as $word) {
                        $q->orWhere('title', 'like', "%{$word}%")
                            ->orWhere('author', 'like', "%{$word}%")
                            ->orWhere('description', 'like', "%{$word}%")
                            ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$word}%"));
                    }
                });

                $matchedBooks = $query->latest('id')->take(4)->get();
            }
        }

        return $matchedBooks->map(function (Book $b) {
            $desc = strip_tags($b->description ?? '');
            $shortDesc = ! empty($desc)
                ? Str::limit($desc, 180, '...')
                : 'Cuốn sách hiện đang được lưu giữ tại kho tài liệu thư viện TIỂU ĐỘI 2P, sẵn sàng phục vụ độc giả mượn và nghiên cứu.';

            return [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author ?: 'Chưa cập nhật',
                'publisher' => $b->publisher ?: 'NXB Thư viện Tổng hợp',
                'publish_year' => $b->publish_year ?: 'Đang cập nhật',
                'cover_url' => $b->cover_url,
                'category' => $b->category?->name ?? 'Tổng hợp',
                'available_copies' => (int) $b->available_copies,
                'quantity' => (int) $b->quantity,
                'can_borrow' => $b->available_copies > 0,
                'description' => $shortDesc,
                'detail_url' => route('books.show', $b->id),
            ];
        });
    }

    /**
     * Thu thập danh sách sách thực tế từ Database để bơm vào System Prompt (RAG).
     */
    protected function getBooksSummaryContext(?Collection $relevantBooks = null): string
    {
        try {
            if ($relevantBooks && $relevantBooks->isNotEmpty()) {
                $books = $relevantBooks->map(function ($b) {
                    return [
                        'id' => $b['id'],
                        'title' => $b['title'],
                        'author' => $b['author'],
                        'category' => $b['category'],
                        'publisher' => $b['publisher'],
                        'publish_year' => $b['publish_year'],
                        'in_stock' => $b['can_borrow'] ? "Còn {$b['available_copies']} cuốn khả dụng" : 'Tạm hết trong kho',
                        'description' => $b['description'],
                        'detail_url' => $b['detail_url'],
                    ];
                });

                return $books->toJson(JSON_UNESCAPED_UNICODE);
            }

            return '[]';
        } catch (\Throwable $e) {
            return '[]';
        }
    }

    /**
     * Gọi Google Gemini API với System Prompt chuyên trách thư viện và Multi-turn History.
     */
    protected function callGeminiApi(string $userMessage, array $history, string $booksSummary, string $apiKey, string $model): ?string
    {
        $systemPrompt = GeminiService::buildLibrarySystemPrompt($booksSummary);

        // 2. Định dạng danh sách tin nhắn Multi-turn cho Gemini API (Đảm bảo luân phiên user <-> model)
        $contents = $this->formatMultiTurnContents($history, $userMessage);

        $modelsToTry = array_unique([$model, 'gemini-flash-lite-latest', 'gemini-flash-latest']);
        $configuredKeys = config('services.gemini.keys', []);
        $keysToTry = array_values(array_unique(array_filter(array_merge(
            [$apiKey, config('services.gemini.key'), config('services.gemini.api_key')],
            is_array($configuredKeys) ? $configuredKeys : []
        ))));

        foreach ($keysToTry as $currentKey) {
            foreach ($modelsToTry as $currentModel) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent?key={$currentKey}";

                $payload = [
                    'system_instruction' => [
                        'parts' => [
                            ['text' => $systemPrompt],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'topP' => 0.9,
                        'maxOutputTokens' => 1000,
                    ],
                ];

                try {
                    $response = Http::timeout(25)->post($url, $payload);

                    if ($response->successful()) {
                        $data = $response->json();
                        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if (! empty($text)) {
                            return $text;
                        }
                    }

                    if ($response->status() === 400) {
                        $fallbackText = $this->callGeminiApiFallbackFormat($userMessage, $history, $systemPrompt, $currentKey, $currentModel);
                        if (! empty($fallbackText)) {
                            return $fallbackText;
                        }
                    }

                    Log::warning("Gemini attempt {$currentModel}: HTTP {$response->status()}");
                } catch (\Throwable $e) {
                    Log::warning("Gemini connection exception on {$currentModel}: ".$e->getMessage());
                }
            }
        }

        return null;
    }

    /**
     * Phương thức gọi dự phòng khi endpoint không hỗ trợ riêng system_instruction.
     */
    protected function callGeminiApiFallbackFormat(string $userMessage, array $history, string $systemPrompt, string $apiKey, string $model): ?string
    {
        $contents = [];
        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => "[CHỈ THỊ HỆ THỐNG]:\n".$systemPrompt."\n\n[TIN NHẮN ĐỘC GIẢ]:\n".$userMessage],
            ],
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $response = Http::timeout(15)->post($url, [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 1000,
            ],
        ]);

        if ($response->successful()) {
            $data = $response->json();

            return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        }

        return null;
    }

    /**
     * Chuẩn hóa mảng hội thoại bảo đảm quy tắc luân phiên: user -> model -> user -> model.
     */
    protected function formatMultiTurnContents(array $history, string $userMessage): array
    {
        $formatted = [];
        $expectedRole = 'user';

        foreach ($history as $turn) {
            $role = $turn['role'] ?? '';
            $text = trim($turn['text'] ?? '');
            if (empty($text)) {
                continue;
            }

            if ($role === $expectedRole) {
                $formatted[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
                $expectedRole = ($role === 'user') ? 'model' : 'user';
            }
        }

        // Nếu lượt cuối trong lịch sử là 'user', xóa đi để chèn tin nhắn hiện tại
        if ($expectedRole === 'model' && ! empty($formatted)) {
            array_pop($formatted);
        }

        // Chèn tin nhắn mới nhất của người dùng
        $formatted[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        return $formatted;
    }

    /**
     * Thông báo mượt mà phong cách Cyberpunk khi mất kết nối API / quá tải quota.
     */
    protected function generateNetworkErrorFallback(string $message): string
    {
        return "⚡ **THÔNG BÁO TỪ TRỢ LÝ AI TIỂU ĐỘI 2P** ⚡\n\n".
               "Đường truyền lượng tử kết nối đến Siêu trí tuệ tạm thời bị gián đoạn hoặc máy chủ đang chịu tải cao.\n\n".
               "> *\"Tri thức là ánh sáng, đôi khi đường truyền có thể chập chờn nhưng ngọn lửa trí tuệ sẽ không bao giờ tắt!\"*\n\n".
               '👉 Bạn vui lòng kiểm tra lại kết nối mạng và gửi lại câu hỏi sau giây lát nhé!';
    }

    /**
     * Bộ máy phản hồi dự phòng tuân thủ quy tắc chỉ hỗ trợ sách, thư viện và chức năng web.
     */
    protected function generateSmartFallbackReply(string $message, mixed $relevantBooks = null): string
    {
        return GeminiService::generateStrictLibraryFallback($message, $relevantBooks);
    }
}
