<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Services\GeminiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
            'history' => 'nullable|array|max:15',
        ], [
            'message.required' => 'Bạn chưa nhập câu hỏi.',
            'message.max' => 'Câu hỏi tối đa 1000 ký tự.',
        ]);

        [$history, $lastSuggestedBooks] = $this->resolveConversationContext($request, 'chat_history');
        $userMessage = trim($data['message']);
        $relevantBooks = $this->resolveBooksWithContext($userMessage, $lastSuggestedBooks);

        // Nếu người dùng xác nhận thuê/mượn trực tiếp cuốn sách đang nhắc tới trong ngữ cảnh
        if ($this->isDirectBorrowConfirmation($userMessage) && $relevantBooks->isNotEmpty()) {
            $targetBookId = (int) $relevantBooks->first()['id'];
            $requestedDays = $this->extractRequestedBorrowDays($userMessage);
            $borrowResult = $this->processBorrowForUser($request->user(), $targetBookId, $requestedDays);

            $replyText = $borrowResult['success']
                ? "🎉 **Đặt mượn thành công!** {$borrowResult['message']}\n\nBạn có thể theo dõi trạng thái đơn tại **[Lịch sử mượn sách](".route('borrows.my').')**.'
                : "⚠️ **Không thể đặt mượn:** {$borrowResult['message']}";

            $history[] = ['role' => 'user', 'text' => $userMessage];
            $history[] = ['role' => 'model', 'text' => $replyText];
            session([
                'chat_history' => array_slice($history, -12),
                'chatbot_last_suggested_books' => $relevantBooks->values()->all(),
            ]);

            return response()->json([
                'success' => $borrowResult['success'],
                'reply' => $replyText,
                'message' => $replyText,
                'suggested_books' => $relevantBooks,
                'borrow_result' => $borrowResult,
            ]);
        }

        $booksContext = $this->getBooksSummaryContext($relevantBooks);

        try {
            $reply = $gemini->chat($history, $userMessage, $booksContext, $relevantBooks);
        } catch (RuntimeException $e) {
            return response()->json(['reply' => $e->getMessage()], 503);
        }

        // Chỉ lưu lịch sử khi gọi thành công; giữ 12 lượt gần nhất
        $history[] = ['role' => 'user', 'text' => $userMessage];
        $history[] = ['role' => 'model', 'text' => $reply];
        session(['chat_history' => array_slice($history, -12)]);
        if ($relevantBooks->isNotEmpty()) {
            session(['chatbot_last_suggested_books' => $relevantBooks->values()->all()]);
        }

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
        session()->forget(['chat_history', 'chatbot_history', 'chatbot_last_suggested_books']);

        return response()->json(['ok' => true]);
    }

    /**
     * Xóa lịch sử hội thoại của Chatbot Widget (route chatbot.clear).
     */
    public function clearHistory(Request $request): JsonResponse
    {
        $request->session()->forget(['chatbot_history', 'chat_history', 'chatbot_last_suggested_books']);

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
            'history' => 'nullable|array|max:15',
            'category_id' => 'nullable|integer|exists:categories,id',
        ]);

        $userMessage = trim($validated['message']);
        $contextCategoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;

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
                    'reply' => "**[THÔNG BÁO HẠN MỨC]:** Bạn đã sử dụng hết 10 lượt hỏi AI miễn phí trong ngày hôm nay của gói Standard Member.\n\nHãy nâng cấp lên gói **[Scholar VIP]** (chỉ 49.000đ/tháng) để trò chuyện và tra cứu sách KHÔNG GIỚI HẠN cùng Trợ lý Thủ thư ảo!",
                    'source' => 'limit_notice',
                ]);
            }

            cache()->put($cacheKey, $currentUsage + 1, now()->endOfDay());
        }

        // 1. ĐỒNG BỘ LỊCH SỬ HỘI THOẠI & SÁCH VỪA GỢI Ý TỪ FRONTEND / SESSION
        [$history, $lastSuggestedBooks] = $this->resolveConversationContext($request, 'chatbot_history');

        // 2. GIẢI MÃ NGỮ CẢNH THAM CHIẾU ("cuốn đó", "cuốn thứ hai", "tác giả đó") HOẶC TÌM SÁCH MỚI
        $relevantBooks = $this->resolveBooksWithContext($userMessage, $lastSuggestedBooks, $contextCategoryId);

        // 3. NẾU ĐỘC GIẢ XÁC NHẬN THUÊ/MƯỢN SÁCH TRONG NGỮ CẢNH ("thuê luôn", "mượn cuốn này", "cho tôi thuê cuốn thứ 2")
        if ($this->isDirectBorrowConfirmation($userMessage) && $relevantBooks->isNotEmpty()) {
            $targetBookId = (int) $relevantBooks->first()['id'];
            $requestedDays = $this->extractRequestedBorrowDays($userMessage);
            $borrowResult = $this->processBorrowForUser($user, $targetBookId, $requestedDays);

            $aiReply = $borrowResult['success']
                ? "🎉 **Đặt mượn thành công!** {$borrowResult['message']}\n\nBạn có thể kiểm tra trạng thái đơn tại trang **[Lịch sử mượn sách](".route('borrows.my').')**.'
                : "⚠️ **Không thể tạo phiếu mượn:** {$borrowResult['message']}";

            $history[] = ['role' => 'user', 'text' => $userMessage];
            $history[] = ['role' => 'model', 'text' => $aiReply];
            $request->session()->put('chatbot_history', array_slice($history, -8));
            $request->session()->put('chatbot_last_suggested_books', $relevantBooks->values()->all());

            return response()->json([
                'success' => $borrowResult['success'],
                'message' => $aiReply,
                'reply' => $aiReply,
                'source' => 'borrow_context_action',
                'suggested_books' => $relevantBooks,
                'borrow_result' => $borrowResult,
            ]);
        }

        $booksSummary = $this->getBooksSummaryContext($relevantBooks);

        $apiKey = config('services.gemini.key') ?: config('services.gemini.api_key');
        $model = config('services.gemini.model') ?: 'gemini-2.5-flash';

        $aiReply = null;
        $source = 'local_fallback';

        // 4. GỌI API GOOGLE GEMINI NẾU CÓ CẤU HÌNH API KEY
        if (! empty($apiKey)) {
            try {
                $aiReply = $this->callGeminiApi($userMessage, $history, $booksSummary, $apiKey, $model);
                if (! empty($aiReply)) {
                    $source = 'gemini';
                }
            } catch (\Throwable $e) {
                Log::warning('Lỗi kết nối Gemini API trong ChatbotController: '.$e->getMessage());
                $aiReply = null;
            }
        }

        // 5. BỘ PHẢN HỒI DỰ PHÒNG NỘI BỘ KHI KHÔNG CÓ API HOẶC LỖI MẠNG
        if (empty($aiReply)) {
            $fallbackReply = $this->generateSmartFallbackReply($userMessage, $relevantBooks);
            if (! empty($apiKey) && $fallbackReply !== GeminiService::OUT_OF_SCOPE_REFUSAL && $relevantBooks->isEmpty()) {
                $aiReply = $this->generateNetworkErrorFallback($userMessage);
            } else {
                $aiReply = $fallbackReply;
            }
        }

        // 6. CẬP NHẬT LỊCH SỬ HỘI THOẠI & SÁCH ĐÃ GỢI Ý VÀO SESSION (Lưu 10 tin nhắn gần nhất)
        $history[] = ['role' => 'user', 'text' => $userMessage];
        $history[] = ['role' => 'model', 'text' => $aiReply];
        $request->session()->put('chatbot_history', array_slice($history, -10));
        if ($relevantBooks->isNotEmpty()) {
            $request->session()->put('chatbot_last_suggested_books', $relevantBooks->values()->all());
        }

        return response()->json([
            'success' => true,
            'message' => $aiReply,
            'reply' => $aiReply,
            'source' => $source,
            'suggested_books' => $relevantBooks,
        ]);
    }

    /**
     * Đăng ký thuê/mượn sách trực tiếp từ luồng Chatbox qua AJAX.
     */
    public function borrowQuick(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn chỉ có thể sài khi đăng nhập',
            ], 401);
        }

        $validated = $request->validate([
            'book_id' => 'required|exists:books,id',
            'days' => 'nullable|integer|min:1|max:30',
        ], [
            'book_id.required' => 'Vui lòng chọn cuốn sách cần mượn.',
            'book_id.exists' => 'Cuốn sách này không tồn tại trong hệ thống.',
        ]);

        $result = $this->processBorrowForUser(
            $request->user(),
            (int) $validated['book_id'],
            isset($validated['days']) ? (int) $validated['days'] : null
        );

        return response()->json($result, $result['status'] ?? ($result['success'] ? 200 : 422));
    }

    /**
     * Xử lý tạo phiếu mượn sách dùng chung cho cả nút bấm nhanh và lệnh xác nhận trong luồng chat.
     *
     * @return array<string, mixed>
     */
    protected function processBorrowForUser($user, int $bookId, ?int $requestedDays = null): array
    {
        if ($user->unpaid_fine > 0) {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'Tài khoản của bạn đang có tiền phạt chưa thanh toán ('.number_format($user->unpaid_fine, 0, ',', '.').' VNĐ). Vui lòng thanh toán phạt tại quầy trước khi mượn sách mới!',
            ];
        }

        $currentBorrowingCount = (int) BorrowRecord::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'borrowing'])
            ->sum('quantity');

        $maxLimit = method_exists($user, 'maxBorrowLimit') ? $user->maxBorrowLimit() : ($user->isVip() ? 10 : 3);
        if ($currentBorrowingCount >= $maxLimit) {
            return [
                'success' => false,
                'status' => 422,
                'message' => "Bạn đang có {$currentBorrowingCount} cuốn sách chờ duyệt / đang mượn (đã đạt giới hạn tối đa {$maxLimit} cuốn). Vui lòng hoàn trả bớt sách hoặc nâng cấp Scholar VIP!",
            ];
        }

        return DB::transaction(function () use ($user, $bookId, $requestedDays) {
            $book = Book::lockForUpdate()->findOrFail($bookId);

            if ($book->available_copies <= 0) {
                return [
                    'success' => false,
                    'status' => 422,
                    'message' => "Cuốn sách \"{$book->title}\" hiện đã hết bản in khả dụng trong kho. Bạn vui lòng quay lại sau!",
                ];
            }

            $existing = BorrowRecord::where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->whereIn('status', ['pending', 'borrowing'])
                ->first();

            if ($existing) {
                $statusText = $existing->status === 'pending' ? 'đang chờ thủ thư phê duyệt' : 'chưa hoàn trả';

                return [
                    'success' => false,
                    'status' => 422,
                    'message' => "Bạn đã gửi yêu cầu mượn cuốn sách \"{$book->title}\" và hiện {$statusText}!",
                ];
            }

            $defaultDays = method_exists($user, 'borrowDurationDays') ? $user->borrowDurationDays() : ($user->isVip() ? 30 : 14);
            $borrowDays = $requestedDays !== null ? min(max($requestedDays, 1), $defaultDays) : $defaultDays;

            $record = BorrowRecord::create([
                'book_id' => $book->id,
                'user_id' => $user->id,
                'borrower_name' => $user->name,
                'borrower_email' => $user->email,
                'borrower_phone' => $user->phone ?? $user->phone_number,
                'quantity' => 1,
                'borrow_date' => Carbon::now()->toDateString(),
                'due_date' => Carbon::now()->addDays($borrowDays)->toDateString(),
                'status' => 'pending',
                'notes' => "Độc giả đăng ký thuê/mượn qua AI Chatbox ({$borrowDays} ngày)",
                'fine_amount' => 0,
                'fine_status' => 'none',
            ]);

            $user->awardExp(50);

            return [
                'success' => true,
                'status' => 200,
                'message' => "Đã gửi yêu cầu thuê/mượn cuốn sách \"{$book->title}\" (thời hạn {$borrowDays} ngày) thành công! Đơn mượn đang chờ thủ thư duyệt (+50 EXP).",
                'borrow_id' => $record->id,
                'book_id' => $book->id,
                'book_title' => $book->title,
                'borrow_days' => $borrowDays,
            ];
        });
    }

    /**
     * Trích xuất lịch sử hội thoại và danh sách sách gợi ý gần nhất từ payload frontend hoặc Laravel Session.
     *
     * @return array{0: array<int, array<string, string>>, 1: array<int, array<string, mixed>>}
     */
    protected function resolveConversationContext(Request $request, string $sessionKey): array
    {
        $clientHistory = $request->input('history');
        $normalizedHistory = [];
        $lastSuggestedBooks = $request->session()->get('chatbot_last_suggested_books', []);

        if (is_array($clientHistory) && ! empty($clientHistory)) {
            foreach (array_slice($clientHistory, -10) as $turn) {
                $role = ($turn['role'] ?? 'user') === 'user' ? 'user' : 'model';
                $text = trim((string) ($turn['content'] ?? $turn['text'] ?? ''));

                if ($text !== '') {
                    $normalizedHistory[] = [
                        'role' => $role,
                        'text' => $text,
                    ];
                }

                if (! empty($turn['books']) && is_array($turn['books'])) {
                    $lastSuggestedBooks = $turn['books'];
                }
            }
        } else {
            $normalizedHistory = $request->session()->get($sessionKey, []);
        }

        return [$normalizedHistory, is_array($lastSuggestedBooks) ? $lastSuggestedBooks : []];
    }

    /**
     * Đối chiếu đại từ chỉ định ("cuốn đó", "cuốn thứ hai", "tác giả đó") với danh sách sách vừa gợi ý ở lượt trước.
     *
     * @param  array<int, array<string, mixed>>  $lastSuggestedBooks
     * @return Collection<int, array<string, mixed>>
     */
    protected function resolveBooksWithContext(string $userMessage, array $lastSuggestedBooks, ?int $contextCategoryId = null): Collection
    {
        $lower = mb_strtolower(trim($userMessage), 'UTF-8');

        if (! empty($lastSuggestedBooks)) {
            $ordinalIndex = null;

            if (preg_match('/(cuốn|quyển|sách)\s*(đầu tiên|thứ nhất|thứ 1|số 1|\b1\b)/u', $lower) === 1) {
                $ordinalIndex = 0;
            } elseif (preg_match('/(cuốn|quyển|sách)\s*(thứ hai|thứ 2|số 2|\b2\b)/u', $lower) === 1) {
                $ordinalIndex = 1;
            } elseif (preg_match('/(cuốn|quyển|sách)\s*(thứ ba|thứ 3|số 3|\b3\b)/u', $lower) === 1) {
                $ordinalIndex = 2;
            } elseif (preg_match('/(cuốn|quyển|sách)\s*(thứ tư|thứ 4|số 4|\b4\b)/u', $lower) === 1) {
                $ordinalIndex = 3;
            } elseif (preg_match('/(cuốn|quyển|sách)\s*cuối/u', $lower) === 1) {
                $ordinalIndex = count($lastSuggestedBooks) - 1;
            }

            if ($ordinalIndex !== null && isset($lastSuggestedBooks[$ordinalIndex]['id'])) {
                $book = Book::with('category')->find((int) $lastSuggestedBooks[$ordinalIndex]['id']);
                if ($book) {
                    return collect([$this->formatBookPayload($book)]);
                }
            }

            $hasDemonstrative = preg_match('/(cuốn đó|cuốn này|cuốn trên|quyển đó|quyển này|quyển trên|sách đó|sách này|tác giả đó|tác giả này|thuê luôn|mượn luôn|đặt luôn|thuê ngay|mượn ngay|còn mấy cuốn|còn hàng không|bao nhiêu cuốn)/u', $lower) === 1;
            if ($hasDemonstrative) {
                $ids = array_values(array_filter(array_map(fn ($b) => (int) ($b['id'] ?? 0), $lastSuggestedBooks)));
                if (! empty($ids)) {
                    $books = Book::with('category')->whereIn('id', $ids)->get()->sortBy(fn ($b) => array_search($b->id, $ids, true));
                    if ($books->isNotEmpty()) {
                        return $books->map(fn (Book $b) => $this->formatBookPayload($b))->values();
                    }
                }
            }
        }

        return $this->searchRelevantBooks($userMessage, $contextCategoryId);
    }

    /**
     * Kiểm tra câu nhắn có phải xác nhận thuê/mượn sách trực tiếp trong ngữ cảnh hay không.
     */
    protected function isDirectBorrowConfirmation(string $userMessage): bool
    {
        $lower = mb_strtolower(trim($userMessage), 'UTF-8');

        $hasBorrowVerb = preg_match('/(thuê luôn|mượn luôn|đặt luôn|thuê ngay|mượn ngay|cho tôi thuê|cho mình thuê|cho tôi mượn|cho mình mượn|đặt mượn|đăng ký mượn|đăng ký thuê)/u', $lower) === 1;
        $hasContextTarget = preg_match('/(cuốn đó|cuốn này|cuốn trên|quyển đó|quyển này|cuốn đầu|cuốn thứ|sách đó|sách này|luôn|ngay)/u', $lower) === 1;
        $isQuestion = preg_match('/(\?|còn mấy|còn không|bao nhiêu|giá|là gì|nội dung|tóm tắt|ở đâu)/u', $lower) === 1;

        return $hasBorrowVerb && $hasContextTarget && ! $isQuestion;
    }

    /**
     * Trích xuất số ngày muốn mượn nếu người dùng có nhắc (ví dụ: "mượn 7 ngày").
     */
    protected function extractRequestedBorrowDays(string $userMessage): ?int
    {
        if (preg_match('/(\d{1,2})\s*ngày/ui', $userMessage, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Kiểm tra quyền xem số lượng tồn kho chính xác (chỉ Admin & Thủ thư).
     */
    protected function canSeeExactStock(): bool
    {
        $user = Auth::user();

        return $user !== null && in_array($user->role, ['admin', 'librarian'], true);
    }

    /**
     * Chuẩn hóa dữ liệu 1 cuốn sách trả về cho Chatbox UI & Context.
     *
     * @return array<string, mixed>
     */
    protected function formatBookPayload(Book $b): array
    {
        $desc = strip_tags($b->description ?? '');
        $shortDesc = ! empty($desc)
            ? Str::limit($desc, 180, '...')
            : 'Cuốn sách hiện đang được lưu giữ tại kho tài liệu thư viện TIỂU ĐỘI 2P, sẵn sàng phục vụ độc giả mượn và nghiên cứu.';

        $canSeeExact = $this->canSeeExactStock();
        $stockStatus = $b->stock_status_label;
        $stockDisplay = $canSeeExact
            ? ($b->available_copies > 0 ? "Còn {$b->available_copies} cuốn khả dụng" : 'Tạm hết trong kho')
            : $stockStatus;

        return [
            'id' => $b->id,
            'title' => $b->title,
            'author' => $b->author ?: 'Chưa cập nhật',
            'publisher' => $b->publisher ?: 'NXB Thư viện Tổng hợp',
            'publish_year' => $b->publish_year ?: 'Đang cập nhật',
            'cover_url' => $b->cover_url,
            'category' => $b->category?->name ?? 'Tổng hợp',
            'available_copies' => $canSeeExact ? (int) $b->available_copies : null,
            'quantity' => $canSeeExact ? (int) $b->quantity : null,
            'stock_status' => $stockStatus,
            'stock_display' => $stockDisplay,
            'can_borrow' => $b->available_copies > 0,
            'description' => $shortDesc,
            'detail_url' => route('books.show', $b->id),
        ];
    }

    /**
     * Xác định danh mục sách (category_id) khớp với câu hỏi hoặc ngữ cảnh trang hiện tại.
     */
    protected function detectTargetCategoryId(string $cleanMessage, ?int $contextCategoryId = null): ?int
    {
        $categories = Category::all(['id', 'name']);

        foreach ($categories as $cat) {
            $catLower = mb_strtolower(trim($cat->name), 'UTF-8');
            if ($catLower !== '' && str_contains($cleanMessage, $catLower)) {
                return (int) $cat->id;
            }
        }

        $aliasMap = [
            'Truyện Anime' => ['anime', 'manga', 'light novel', 'truyện tranh', 'truyện nhật', 'otaku'],
            'CNTT' => ['cntt', 'code', 'lập trình', 'công nghệ thông tin', 'phần mềm', 'python', 'javascript', 'php', 'laravel', 'java', 'trí tuệ nhân tạo', 'an toàn thông tin', 'khoa học máy tính'],
            'Kinh doanh' => ['kinh doanh', 'quản trị', 'khởi nghiệp', 'startup', 'marketing', 'bán hàng', 'kinh tế'],
            'Chứng khoán' => ['chứng khoán', 'cổ phiếu', 'đầu tư', 'tài chính', 'phân tích kỹ thuật', 'giao dịch'],
            'Học ngoại ngữ' => ['ngoại ngữ', 'tiếng anh', 'tiếng trung', 'tiếng nhật', 'tiếng hàn', 'ielts', 'toeic', 'hsk', 'jlpt'],
            'Tâm lý học' => ['tâm lý', 'hành vi', 'nhận thức', 'cảm xúc'],
            'Kỹ năng sống' => ['kỹ năng sống', 'kỹ năng mềm', 'phát triển bản thân', 'giao tiếp', 'thói quen'],
            'Văn học' => ['văn học', 'tiểu thuyết', 'tác phẩm kinh điển', 'truyện ngắn', 'thơ'],
            'Khoa học & Vũ trụ' => ['khoa học', 'vũ trụ', 'vật lý', 'thiên văn', 'sinh học', 'hóa học'],
            'Lịch sử & Triết học' => ['lịch sử', 'triết học', 'sử học', 'chiến tranh', 'nhân loại'],
            'Y học & Sức khỏe' => ['y học', 'sức khỏe', 'dinh dưỡng', 'bệnh', 'y tế', 'ẩm thực', 'nấu ăn'],
            'Nghệ thuật & Thiết kế' => ['nghệ thuật', 'thiết kế', 'hội họa', 'mỹ thuật', 'kiến trúc', 'âm nhạc', 'đồ họa'],
            'Thiếu nhi & Tuổi mới lớn' => ['thiếu nhi', 'trẻ em', 'tuổi mới lớn', 'cổ tích', 'truyện thiếu nhi'],
        ];

        foreach ($aliasMap as $catName => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($cleanMessage, $kw)) {
                    $matched = $categories->first(
                        fn ($c) => mb_strtolower(trim($c->name), 'UTF-8') === mb_strtolower($catName, 'UTF-8')
                    );
                    if ($matched) {
                        return (int) $matched->id;
                    }
                }
            }
        }

        return $contextCategoryId;
    }

    /**
     * Kiểm tra xem độc giả có thực sự đang muốn tìm, mượn hoặc xin gợi ý sách hay không.
     */
    protected function wantsBookSuggestion(string $message, ?int $contextCategoryId = null): bool
    {
        $clean = mb_strtolower(trim($message), 'UTF-8');

        $isSystemOrSupportQuery = preg_match(
            '/(^(xin )?chào|hello|hi\b|cảm ơn|thanks|đăng nhập|đăng ký|mật khẩu|tài khoản|nạp tiền|vietqr|ví điện tử|số dư|scholar vip|gói vip|nâng cấp|gia hạn|điểm danh|nhiệm vụ|bảng phong thần|đua top|phí phạt|tiền phạt|quá hạn|thủ thư|liên hệ|giờ mở cửa|hướng dẫn|cách mượn|cách trả|làm sao để mượn|quy định|giỏ sách|mượn trả|mượn \/ trả|trả sách)/u',
            $clean
        ) === 1;

        if ($isSystemOrSupportQuery && preg_match('/(gợi ý|đề xuất|giới thiệu sách|tìm sách|tìm cuốn|sách hay|sách nào|cuốn nào)/u', $clean) !== 1) {
            return false;
        }

        if ($this->detectTargetCategoryId($clean, null) !== null) {
            return true;
        }

        if ($contextCategoryId !== null && preg_match('/(gợi ý|đề xuất|sách hay|sách nào|cuốn nào|nên đọc|chọn giúp)/u', $clean) === 1) {
            return true;
        }

        return preg_match(
            '/(gợi ý|đề xuất|giới thiệu sách|tìm sách|tìm cuốn|tìm quyển|sách hay|sách nào|cuốn nào|quyển nào|có sách|có truyện|có cuốn|nên đọc|muốn đọc|đọc gì|tác giả|thể loại|chữa lành tâm trạng|tiếp thêm động lực|sách theo chủ đề|buồn|stress|áp lực|cô đơn|chữa lành|mệt mỏi|thất tình|chán nản)/u',
            $clean
        ) === 1;
    }

    /**
     * Tìm kiếm sách thực tế từ Database dựa vào câu hỏi của người dùng và cảm xúc / tâm trạng để gợi ý và hỗ trợ thuê/mượn.
     * Liên kết toàn bộ cơ sở dữ liệu sách, ưu tiên khớp chính xác danh mục, tên sách, tác giả và cảm xúc độc giả.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function searchRelevantBooks(string $message, ?int $contextCategoryId = null): Collection
    {
        if (! $this->wantsBookSuggestion($message, $contextCategoryId)) {
            return collect();
        }

        $raw = trim($message);
        $clean = mb_strtolower($raw, 'UTF-8');

        // ƯU TIÊN 0: KHỚP CHÍNH XÁC DANH MỤC / THỂ LOẠI SÁCH ĐANG CÓ TRONG CSDL
        $targetCategoryId = $this->detectTargetCategoryId($clean, $contextCategoryId);
        if ($targetCategoryId !== null) {
            $categoryBooks = Book::with('category')
                ->where('category_id', $targetCategoryId)
                ->orderByRaw('CASE WHEN available_copies > 0 THEN 0 ELSE 1 END')
                ->latest('id')
                ->take(8)
                ->get();

            if ($categoryBooks->isNotEmpty()) {
                return $categoryBooks->map(fn (Book $b) => $this->formatBookPayload($b));
            }
        }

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
                ->take(8)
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

                $matchedBooks = $query->latest('id')->take(8)->get();
            }
        }

        // ƯU TIÊN 3: TRA CỨU THEO TỪ KHÓA CHUYÊN NGÀNH / THỂ LOẠI / MÔ TẢ (CÓ MỞ RỘNG TỪ ĐỒNG NGHĨA)
        if ($matchedBooks->isEmpty()) {
            $stopWords = ['có', 'sách', 'nào', 'về', 'không', 'cho', 'tôi', 'hỏi', 'tìm', 'các', 'những', 'cuốn', 'quyển', 'thư', 'viện', 'hãy', 'gợi', 'ý', 'một', 'vài', 'muốn', 'đọc', 'thuê', 'mượn', 'nhé', 'ạ', 'với', 'ở', 'đây', 'của', 'là'];
            $synonymMap = [
                'code' => ['lập trình', 'cntt', 'công nghệ thông tin'],
                'it' => ['cntt', 'công nghệ thông tin', 'lập trình'],
                'startup' => ['khởi nghiệp', 'kinh doanh'],
                'tiền' => ['tài chính', 'chứng khoán', 'đầu tư'],
                'truyện' => ['truyện anime', 'manga', 'văn học'],
            ];
            $rawWords = preg_split('/[\s,\.\?\!\:\;]+/u', $clean);
            $words = array_values(array_filter($rawWords, fn ($w) => mb_strlen($w) >= 2 && ! in_array($w, $stopWords, true)));
            $expandedWords = $words;
            foreach ($words as $w) {
                if (isset($synonymMap[$w])) {
                    $expandedWords = array_merge($expandedWords, $synonymMap[$w]);
                }
            }
            $expandedWords = array_values(array_unique($expandedWords));

            if (! empty($expandedWords)) {
                $query = Book::with('category');
                $query->where(function ($q) use ($expandedWords) {
                    foreach ($expandedWords as $word) {
                        $q->orWhere('title', 'like', "%{$word}%")
                            ->orWhere('author', 'like', "%{$word}%")
                            ->orWhere('description', 'like', "%{$word}%")
                            ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$word}%"));
                    }
                });

                $matchedBooks = $query->latest('id')->take(8)->get();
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
                        'in_stock' => $b['stock_display'] ?? $b['stock_status'] ?? 'Còn sách',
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
     * Thu thập danh mục kèm số lượng đầu sách thực tế.
     */
    protected function getCategoriesWithCountsSummary(): string
    {
        try {
            return Category::withCount('books')
                ->orderBy('id')
                ->get()
                ->map(fn (Category $c): string => "{$c->name} ({$c->books_count} cuốn)")
                ->implode(', ');
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Thu thập danh sách tổng quan 18 cuốn sách mới/nổi bật để AI luôn nắm được kho sách.
     */
    protected function getOverviewBooksContext(): string
    {
        try {
            $canSeeExact = $this->canSeeExactStock();

            return Book::with('category:id,name')
                ->where('available_copies', '>', 0)
                ->latest('id')
                ->take(18)
                ->get()
                ->map(function (Book $b) use ($canSeeExact): array {
                    return [
                        'id' => $b->id,
                        'title' => $b->title,
                        'author' => $b->author ?: 'Chưa cập nhật',
                        'category' => $b->category?->name ?? 'Tổng hợp',
                        'in_stock' => $canSeeExact ? "Còn {$b->available_copies} cuốn khả dụng" : $b->stock_status_label,
                    ];
                })
                ->toJson(JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            return '[]';
        }
    }

    /**
     * Thu thập ngữ cảnh cá nhân hóa an toàn của người dùng đang đăng nhập (không chứa mật khẩu/token).
     */
    protected function buildUserContext(): string
    {
        $user = Auth::user();
        if (! $user) {
            return '';
        }

        try {
            $user->loadMissing('wallet');
            $activeBorrows = $user->borrowRecords()
                ->with('book:id,title')
                ->whereIn('status', ['borrowing', 'pending', 'overdue'])
                ->latest('id')
                ->take(5)
                ->get()
                ->map(fn (BorrowRecord $r): array => [
                    'book_title' => $r->book?->title ?? 'Sách #'.$r->book_id,
                    'status' => $r->status,
                    'due_date' => $r->due_date ? $r->due_date->format('d/m/Y') : null,
                ])
                ->all();

            return json_encode([
                'name' => $user->name,
                'role' => $user->role_name,
                'wallet_balance' => number_format((float) ($user->wallet?->balance ?? 0), 0, ',', '.').' VNĐ',
                'is_vip' => $user->isVip(),
                'vip_expires_at' => $user->vip_expires_at ? $user->vip_expires_at->format('d/m/Y') : null,
                'exp' => (int) ($user->exp ?? 0),
                'title_badge' => $user->title_badge ?? 'Tân Thủ Nhập Môn',
                'active_borrows' => $activeBorrows,
            ], JSON_UNESCAPED_UNICODE) ?: '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Gọi Google Gemini API với System Prompt chuyên trách thư viện và Multi-turn History.
     */
    protected function callGeminiApi(string $userMessage, array $history, string $booksSummary, string $apiKey, string $model): ?string
    {
        $categoriesSummary = $this->getCategoriesWithCountsSummary();
        $userContext = $this->buildUserContext();
        $overviewBooksSummary = $this->getOverviewBooksContext();

        $systemPrompt = GeminiService::buildLibrarySystemPrompt(
            $booksSummary,
            $categoriesSummary,
            $userContext,
            $overviewBooksSummary
        );

        // 2. Định dạng danh sách tin nhắn Multi-turn cho Gemini API (Đảm bảo luân phiên user <-> model)
        $contents = $this->formatMultiTurnContents($history, $userMessage);

        $modelsToTry = array_unique([$model, 'gemini-2.5-flash', 'gemini-flash-latest', 'gemini-flash-lite-latest']);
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
     * Thông báo mượt mà khi mất kết nối API / quá tải quota.
     */
    protected function generateNetworkErrorFallback(string $message): string
    {
        return "**[THÔNG BÁO TỪ TRỢ LÝ AI TIỂU ĐỘI 2P]**\n\n".
               "Đường truyền kết nối đến máy chủ AI tạm thời bị gián đoạn hoặc hệ thống đang chịu tải cao.\n\n".
               "> *\"Tri thức là ánh sáng, đôi khi đường truyền có thể chập chờn nhưng ngọn lửa trí tuệ sẽ không bao giờ tắt!\"*\n\n".
               'Bạn vui lòng kiểm tra lại kết nối mạng và gửi lại câu hỏi sau giây lát nhé!';
    }

    /**
     * Bộ máy phản hồi dự phòng tuân thủ quy tắc chỉ hỗ trợ sách, thư viện và chức năng web.
     */
    protected function generateSmartFallbackReply(string $message, mixed $relevantBooks = null): string
    {
        return GeminiService::generateStrictLibraryFallback($message, $relevantBooks);
    }
}
