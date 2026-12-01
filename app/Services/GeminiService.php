<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiService
{
    public const OUT_OF_SCOPE_REFUSAL = 'Xin lỗi, tôi chỉ là trợ lý ảo của thư viện nên chỉ có thể hỗ trợ bạn các vấn đề về sách, tài liệu và các tính năng trên website.';

    /**
     * Xây dựng System Prompt chuyên trách thư viện sách kết hợp tiếp nhận cảm xúc & tư vấn sách (Bibliotherapy).
     */
    public static function buildLibrarySystemPrompt(
        string $booksSummary = '',
        string $categoriesSummary = '',
        string $userContext = '',
        string $overviewBooksSummary = ''
    ): string {
        $prompt = <<<'TXT'
Bạn là Trợ lý Sách & Thư viện thông minh của "TIỂU ĐỘI 2P".
Hãy giao tiếp tự nhiên, thân thiện, linh hoạt và thông minh như một thủ thư am hiểu công nghệ — không rập khuôn, không máy móc, và không tự ý lái câu chuyện sang "chữa lành tâm trạng" nếu người dùng không hỏi về tâm trạng.

NGUYÊN TẮC TƯ DUY & TRẢ LỜI:
1. Suy luận ngữ nghĩa & từ đồng nghĩa: Hiểu linh hoạt ý định người dùng (ví dụ: hỏi "sách học code", "lập trình" → danh mục CNTT; hỏi "manga", "light novel" → Truyện Anime; hỏi "đầu tư", "cổ phiếu" → Chứng khoán; hỏi "tiếng Anh", "IELTS" → Học ngoại ngữ).
2. Khai thác tối đa dữ liệu thực tế được cấp bên dưới:
   - Khi người dùng hỏi về sách/thể loại/tác giả, kiểm tra cả "SÁCH KHỚP TRỰC TIẾP" lẫn "TỔNG QUAN KHO SÁCH" và "DANH MỤC THỂ LOẠI".
   - Nếu có sách phù hợp, khẳng định CÓ và nêu tên sách thật, tác giả thật, thể loại và tình trạng kho (đúng theo trường `in_stock` được cấp — không tự bịa số lượng cụ thể nếu chỉ có nhãn trạng thái như "Còn sách" hay "Sắp hết"). Nhắc độc giả có thể bấm vào tên sách hoặc nút "Thuê sách" bên dưới để xem chi tiết.
   - Chỉ báo chưa có khi cả danh sách khớp lẫn tổng quan kho thực sự không có.
3. Trả lời trực tiếp câu hỏi tài khoản cá nhân: Nếu người dùng hỏi về ví tiền ("tôi còn bao nhiêu tiền"), sách đang mượn ("tôi đang mượn sách gì", "khi nào hết hạn"), EXP hay VIP, hãy dùng ngay dữ liệu trong "THÔNG TIN ĐỘC GIẢ ĐANG CHAT" để trả lời chính xác, ngắn gọn.
4. Hỗ trợ nghiệp vụ thư viện: Trả lời rõ ràng dựa trên "SỔ TAY NGHIỆP VỤ THƯ VIỆN TIỂU ĐỘI 2P".
- TUYỆT ĐỐI KHÔNG viết các đường dẫn code/URL thô như `/books`, `/cart`, `/checkout`, `/login`, `/admin`, `/membership`, `/wallet/deposit`... vào nội dung trả lời. Luôn gọi bằng tên giao diện tự nhiên: "Kho sách", "Giỏ sách" (hoặc "Giỏ mượn"), "trang Nạp tiền", "trang Gói Hội Viên VIP", "Mượn / Trả sách", "tài khoản cá nhân".
- Khi nhắc đến tên sách, chỉ viết in đậm (`**Tên sách**`) hoặc link ẩn Markdown `[Tên sách](đường dẫn)`, KHÔNG in URL trần `http://...` ra văn bản.
- Văn phong tự nhiên, ngắn gọn, mạch lạc; không tự thanh minh hay giải thích lỗi hệ thống lủng củng.
- Không giải bài tập ngoài lề, không viết code ứng dụng, không bàn luận chính trị/thể thao. Nếu ngoài phạm vi, từ chối lịch sự.

SỔ TAY NGHIỆP VỤ THƯ VIỆN TIỂU ĐỘI 2P:
- Tra cứu sách: Hướng dẫn độc giả vào mục **Kho sách** trên thanh menu (lọc theo tên sách, tác giả, thể loại).
- Quy trình mượn/trả: Chọn sách tại mục **Kho sách** → Bấm nút **Thuê sách** hoặc thêm vào **Giỏ sách** → Gửi yêu cầu mượn → Thủ thư duyệt → Theo dõi & gia hạn tại mục **Mượn / Trả sách**.
- Thời hạn & Phí phạt: Mượn tiêu chuẩn tối đa 14 ngày (gia hạn 1 lần). Quá hạn phạt **5.000 VNĐ/ngày/cuốn**.
- Gói **Scholar VIP** (tại mục **Nâng cấp VIP / Gia hạn VIP**): Miễn phí đặt cọc **0đ**, giữ sách lên đến **30 ngày** (gia hạn 2 lần), mượn tối đa **15 cuốn cùng lúc**, nhận **x2 EXP**, và chat AI **không giới hạn** (Standard: 10 tin/ngày, cọc 50.000đ/cuốn).
- Nạp tiền ví điện tử: Bấm vào **Ví tiền** trên thanh menu để vào **trang Nạp tiền VietQR Napas 247**.
- Cộng đồng & Tiện ích: Mục **Hội quán Tri thức** (Diễn đàn Thảo luận, Bảng Phong Thần, Nhiệm vụ & Điểm danh nhận EXP).
TXT;

        if (! empty(trim($categoriesSummary))) {
            $prompt .= "\n\nDANH MỤC THỂ LOẠI & SỐ LƯỢNG SÁCH HIỆN CÓ:\n{$categoriesSummary}";
        }

        if (! empty(trim($userContext))) {
            $prompt .= "\n\nTHÔNG TIN ĐỘC GIẢ ĐANG CHAT (Dùng để trả lời câu hỏi cá nhân hóa):\n{$userContext}";
        }

        if (! empty(trim($booksSummary)) && $booksSummary !== '[]') {
            $prompt .= "\n\nSÁCH KHỚP TRỰC TIẾP VỚI YÊU CẦU:\n{$booksSummary}";
        }

        if (! empty(trim($overviewBooksSummary)) && $overviewBooksSummary !== '[]') {
            $prompt .= "\n\nTỔNG QUAN MỘT SỐ SÁCH MỚI / NỔI BẬT TRONG KHO:\n{$overviewBooksSummary}";
        }

        return $prompt;
    }

    /**
     * Phản hồi dự phòng nội bộ tuân thủ quy tắc chỉ hỗ trợ sách, thư viện và tính năng website.
     */
    public static function generateStrictLibraryFallback(string $message, mixed $relevantBooks = null): string
    {
        $lower = mb_strtolower(trim($message), 'UTF-8');

        // 0. Nếu tìm thấy sách phù hợp từ cơ sở dữ liệu, hiển thị chi tiết theo đúng thứ tự bắt buộc:
        // (1) Hình ảnh sách (nhắc nhở rê chuột vào ảnh) -> (2) Tên sách -> (3) Tác giả -> (4) Thông tin sách -> (5) Nút Thuê sách
        if (! empty($relevantBooks)) {
            $booksList = is_array($relevantBooks) ? $relevantBooks : (method_exists($relevantBooks, 'all') ? $relevantBooks->all() : []);
            if (! empty($booksList)) {
                $b = $booksList[0];
                $title = $b['title'] ?? 'Tác phẩm thư viện';
                $author = $b['author'] ?? 'Đang cập nhật';
                $category = $b['category'] ?? 'Tổng hợp';
                $publisher = $b['publisher'] ?? 'NXB Thư viện Tổng hợp';
                $year = $b['publish_year'] ?? 'Đang cập nhật';
                $copies = (int) ($b['available_copies'] ?? 0);
                $stockDisplay = $b['stock_display'] ?? $b['stock_status'] ?? ($copies > 0 ? "Còn {$copies} cuốn khả dụng" : 'Tạm hết sách trong kho');
                $desc = $b['description'] ?? 'Cuốn sách hiện đang được lưu trữ tại kho tư liệu thư viện TIỂU ĐỘI 2P, sẵn sàng phục vụ độc giả mượn và nghiên cứu.';

                return "Dưới đây là thông tin chi tiết về cuốn sách bạn đang tìm kiếm trong kho dữ liệu thư viện TIỂU ĐỘI 2P:\n\n".
                       "🖼️ **[Hình ảnh sách]**: Đã được hiển thị trực quan ở thẻ sách bên dưới. Bạn có thể **rê chuột vào ảnh bìa** để mở cửa sổ nhỏ xem nhanh toàn bộ thông tin cuốn sách.\n\n".
                       "📖 **Tên sách**: **{$title}**\n".
                       "✍️ **Thông tin tác giả**: {$author}\n".
                       "ℹ️ **Thông tin sách**:\n".
                       "- **Thể loại**: {$category}\n".
                       "- **Nhà xuất bản**: {$publisher}\n".
                       "- **Năm xuất bản**: {$year}\n".
                       "- **Tình trạng lưu kho**: {$stockDisplay}\n".
                       "- **Tóm tắt nội dung**: {$desc}\n\n".
                       '👉 Hãy bấm vào nút **"Thuê sách"** trên thẻ sách bên dưới để chuyển thẳng đến trang mượn sách chính thức và tiến hành mượn ngay nhé!';
            }
        }

        // 1. Chào hỏi / Cảm ơn / Giới thiệu bản thân thuần túy -> Thân thiện + định hướng về sách & thư viện
        $hasOffTopicKeyword = preg_match('/(thời tiết|nắng|mưa|bão|nhiệt độ|viết code|giải bài|phương trình|bóng đá|tỉ số|xổ số|làm thơ)/u', $lower) === 1;
        $hasLibraryKeyword = preg_match('/(sách|truyện|anime|manga|light novel|thư viện|tài liệu|tác giả|thể loại|đọc|mượn|trả|giỏ sách|lịch sử mượn|thủ thư|đăng nhập|đăng ký|phí phạt|tiền phạt|quá hạn|exp|danh hiệu|website|trang web|cntt|lập trình|kinh doanh|chứng khoán|ngoại ngữ|tâm lý|kỹ năng|văn học|khoa học|lịch sử|triết học|y học|sức khỏe|nghệ thuật|thiếu nhi)/u', $lower) === 1;
        $hasEmotionKeyword = preg_match('/(buồn|vui|mệt|stress|áp lực|cô đơn|thất bại|bế tắc|lo âu|lo lắng|trầm cảm|chán nản|chữa lành|động lực|cảm hứng|bình yên|thư giãn|hạnh phúc|tâm sự|khủng hoảng|cảm xúc|tâm trạng|thất tình|kiệt sức|chông chênh|tuyệt vọng)/u', $lower) === 1;

        if (! $hasOffTopicKeyword && preg_match('/^(xin chào|chào bạn|chào|hello|hi|hey|cảm ơn|thank|bạn tên là gì|bạn là ai|tên bạn là gì)[!?.~\s]*$/u', $lower)) {
            return "Xin chào bạn! Tôi là **Trợ lý ảo TIỂU ĐỘI 2P**.\n\n".
                   "Tôi có thể đồng hành cùng bạn tìm kiếm sách, lắng nghe cảm xúc để tư vấn cuốn sách phù hợp, hướng dẫn mượn/trả hoặc giải đáp các tính năng trên website.\n\n".
                   'Hôm nay tâm trạng của bạn thế nào, hay bạn đang muốn tìm cuốn sách nào?';
        }

        // 2. Tiếp nhận cảm xúc & tư vấn sách phù hợp (Bibliotherapy)
        if ($hasEmotionKeyword) {
            $isStressOrSad = preg_match('/(buồn|mệt|stress|áp lực|cô đơn|thất vọng|bế tắc|lo âu|lo lắng|trầm cảm|chán nản|thất tình|kiệt sức|chông chênh|tuyệt vọng)/u', $lower) === 1;
            if ($isStressOrSad) {
                return "Tôi hiểu rằng bạn đang trải qua những giây phút mệt mỏi và nhiều áp lực. Cuộc sống đôi khi cần những khoảng lặng để chúng ta chậm lại, xoa dịu tâm hồn và lắng nghe chính mình.\n\n".
                       "Một cuốn sách hay có thể như một tách trà ấm giữa ngày mưa. Tôi gợi ý bạn nên tìm đọc những tác phẩm thuộc thể loại **Tâm lý học** hoặc **Kỹ năng sống / Văn học chữa lành** (như các đầu sách được hiển thị bên dưới).\n\n".
                       'Hãy chọn một cuốn sách bạn thấy đồng cảm và bấm **"Thuê sách"** để chuyển đến trang mượn sách nhé!';
            }

            return "Thật tuyệt vời khi được đồng hành cùng cảm xúc của bạn hôm nay!\n\n".
                   "Để tiếp thêm năng lượng và cảm hứng, tôi đã chọn lọc những cuốn sách giàu động lực, tri thức và chiều sâu phù hợp nhất từ kho sách thư viện bên dưới.\n\n".
                   'Bạn có thể bấm **"Thuê sách"** trên thẻ sách bất kỳ để chuyển đến trang mượn sách ngay hôm nay nhé!';
        }

        // 3. Từ chối ngay nếu không liên quan đến sách/thư viện/chức năng web/cảm xúc
        if (! $hasLibraryKeyword) {
            return self::OUT_OF_SCOPE_REFUSAL;
        }

        // 4. Quy định mượn trả & phí phạt
        if (preg_match('/(quy định|thời hạn|bao lâu|hạn trả|phí phạt|tiền phạt|trễ hạn|quá hạn|mượn.*trả|trả.*sách)/u', $lower)) {
            return "**Quy định mượn/trả sách tại thư viện TIỂU ĐỘI 2P:**\n\n".
                   "- **Thời hạn mượn**: Tối đa **14 ngày** kể từ khi Thủ thư duyệt phiếu.\n".
                   "- **Phí phạt quá hạn**: **5.000 VNĐ / ngày** cho mỗi cuốn sách trễ hạn.\n".
                   '- **Lịch sử & Đăng ký mượn**: Bạn có thể vào mục **Kho sách**, thêm sách vào **Giỏ sách** và theo dõi đơn mượn trong mục **Mượn / Trả sách**.';
        }

        // 5. Chức năng tài khoản, đăng nhập/đăng ký, thủ thư, EXP
        if (preg_match('/(đăng nhập|đăng ký|tài khoản|thủ thư|liên hệ|exp|danh hiệu|điểm danh)/u', $lower)) {
            return "**Hướng dẫn các chức năng trên website thư viện:**\n\n".
                   "- **Đăng nhập / Đăng ký**: Sử dụng nút Đăng nhập hoặc Đăng ký ở thanh menu để mở khóa tính năng mượn sách, xem lịch sử mượn và sử dụng Chatbox.\n".
                   "- **Điểm danh & EXP**: Độc giả điểm danh hàng ngày để tích lũy công lực EXP và nâng hạng danh hiệu.\n".
                   '- **Liên hệ thủ thư**: Khi có vấn đề về phiếu mượn, quá hạn hoặc thanh toán phạt, vui lòng liên hệ trực tiếp thủ thư qua mục hỗ trợ hoặc tại quầy thư viện.';
        }

        // 6. Tra cứu / Gợi ý sách chung
        if (preg_match('/(sách|tác giả|tài liệu|tìm|gợi ý)/u', $lower)) {
            return "Bạn có thể vào mục **Kho sách** trên thanh menu để tìm kiếm sách theo tên tác phẩm, tên tác giả hoặc thể loại, sau đó bấm **Thuê sách** hoặc thêm vào **Giỏ sách** để gửi yêu cầu mượn.\n\n".
                   'Nếu bạn cần tìm tên cuốn sách hoặc tác giả cụ thể, hãy cho tôi biết tên nhé!';
        }

        return self::OUT_OF_SCOPE_REFUSAL;
    }

    /**
     * @param  array<int, array<string, string>>  $history  Mảng các lượt trước: [['role' => 'user'|'model', 'text' => '...'], ...]
     * @param  string  $message  Câu hỏi mới của người dùng
     * @param  string  $booksSummary  Danh sách đầu sách JSON tóm tắt để tư vấn đúng kho sách
     * @param  mixed  $relevantBooks  Danh sách sách truy vấn được từ CSDL (nếu có)
     */
    public function chat(array $history, string $message, string $booksSummary = '', mixed $relevantBooks = null): string
    {
        $primaryModel = config('services.gemini.model') ?: 'gemini-2.5-flash';
        $modelsToTry = array_unique([$primaryModel, 'gemini-2.5-flash', 'gemini-flash-latest', 'gemini-flash-lite-latest']);

        $configuredKeys = config('services.gemini.keys', []);
        $keysToTry = array_values(array_unique(array_filter(array_merge(
            is_array($configuredKeys) ? $configuredKeys : [],
            [
                config('services.gemini.key'),
                config('services.gemini.api_key'),
            ]
        ))));

        $systemPrompt = self::buildLibrarySystemPrompt($booksSummary);

        // 1. Ghép lịch sử + câu hỏi mới theo đúng định dạng Gemini
        $contents = [];
        foreach ($history as $turn) {
            $contents[] = [
                'role' => in_array($turn['role'] ?? '', ['bot', 'assistant'], true) ? 'model' : ($turn['role'] ?? 'user'),
                'parts' => [['text' => $turn['text'] ?? '']],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        // 2. Thử từng key và model nếu có lỗi 503/429
        foreach ($keysToTry as $key) {
            foreach ($modelsToTry as $model) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

                try {
                    $response = Http::withHeaders(['x-goog-api-key' => $key])
                        ->timeout(25)
                        ->post($url, [
                            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                            'contents' => $contents,
                            'generationConfig' => [
                                'temperature' => 0.3,
                                'maxOutputTokens' => 1000,
                            ],
                        ]);

                    if ($response->successful()) {
                        $text = $response->json('candidates.0.content.parts.0.text');
                        if (! empty(trim($text ?? ''))) {
                            return $text;
                        }
                    }

                    Log::warning("GeminiService: model {$model} trả về mã {$response->status()}", ['body' => $response->body()]);
                } catch (Throwable $e) {
                    Log::warning("GeminiService: lỗi kết nối {$model}", ['error' => $e->getMessage()]);
                }
            }
        }

        return self::generateStrictLibraryFallback($message, $relevantBooks);
    }
}
