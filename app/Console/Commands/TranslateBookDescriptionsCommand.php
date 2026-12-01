<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class TranslateBookDescriptionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'books:translate-descriptions
                            {--from-id=0 : Bắt đầu xử lý từ ID sách}
                            {--limit=0 : Giới hạn số cuốn sách xử lý trong 1 lần chạy}
                            {--force : Xử lý lại cả những sách đã có mô tả tiếng Việt ngắn gọn}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dịch và chuẩn hóa cột description trong bảng books sang tiếng Việt súc tích bằng Gemini API';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $apiKeys = $this->resolveApiKeys();
        if (empty($apiKeys)) {
            $this->error('Không tìm thấy GEMINI_API_KEY trong file .env hoặc config/services.php!');

            return self::FAILURE;
        }

        $fromId = (int) $this->option('from-id');
        $limit = (int) $this->option('limit');
        $force = (bool) $this->option('force');

        $baseQuery = Book::query()->where('id', '>=', $fromId)->orderBy('id');
        $totalBooks = (clone $baseQuery)->count();

        if ($totalBooks === 0) {
            $this->info('Không có cuốn sách nào cần xử lý.');

            return self::SUCCESS;
        }

        $this->info("Bắt đầu kiểm tra & chuẩn hóa mô tả cho {$totalBooks} cuốn sách...");

        $processed = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $stoppedByLimit = false;

        $baseQuery->chunkById(50, function ($books) use (
            $apiKeys,
            $totalBooks,
            $limit,
            $force,
            &$processed,
            &$updated,
            &$skipped,
            &$failed,
            &$stoppedByLimit
        ): bool {
            foreach ($books as $book) {
                $processed++;

                if (! $force && ! $this->needsNormalization($book->description)) {
                    $skipped++;
                    $this->line("[{$processed}/{$totalBooks}] Bỏ qua (đã chuẩn tiếng Việt): {$book->title}");

                    continue;
                }

                $newDescription = $this->generateVietnameseDescription($book, $apiKeys);

                if (! empty($newDescription)) {
                    $book->description = $newDescription;
                    $book->save();
                    $updated++;
                    $this->info("[{$processed}/{$totalBooks}] Đã cập nhật: {$book->title}");
                } else {
                    $failed++;
                    $this->warn("[{$processed}/{$totalBooks}] Thất bại khi gọi AI: {$book->title}");
                }

                // Nghỉ hợp lý giữa các lần gọi API để tránh lỗi 429 Too Many Requests
                usleep(350000);

                if ($limit > 0 && $updated >= $limit) {
                    $stoppedByLimit = true;

                    return false;
                }
            }

            return true;
        });

        $this->newLine();
        $this->info("Hoàn tất! Cập nhật: {$updated} | Bỏ qua: {$skipped} | Lỗi: {$failed}".($stoppedByLimit ? " (Đã dừng theo --limit={$limit})" : ''));

        return self::SUCCESS;
    }

    /**
     * Lấy danh sách Gemini API Key từ .env và config/services.php.
     *
     * @return array<int, string>
     */
    protected function resolveApiKeys(): array
    {
        $configuredKeys = config('services.gemini.keys', []);
        $primaryKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');

        return array_values(array_unique(array_filter(array_merge(
            [$primaryKey],
            is_array($configuredKeys) ? $configuredKeys : []
        ))));
    }

    /**
     * Kiểm tra xem mô tả có cần dịch / tóm gọn / viết mới hay không.
     */
    protected function needsNormalization(?string $description): bool
    {
        $clean = trim(strip_tags((string) $description));

        if ($clean === '') {
            return true;
        }

        $placeholders = [
            'đang cập nhật mô tả sách.',
            'đang cập nhật mô tả sách',
            'đang cập nhật',
            'chưa có mô tả',
            'không có mô tả',
        ];

        if (in_array(mb_strtolower($clean, 'UTF-8'), $placeholders, true)) {
            return true;
        }

        // Kiểm tra có dấu tiếng Việt đặc trưng không (nếu không có -> tiếng Anh hoặc ngôn ngữ khác)
        $hasVietnameseDiacritics = preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', $clean) === 1;
        if (! $hasVietnameseDiacritics) {
            return true;
        }

        // Nếu tiếng Việt nhưng quá dài dòng (> 750 ký tự), chuẩn hóa gọn lại thành 3-5 câu
        if (mb_strlen($clean, 'UTF-8') > 750) {
            return true;
        }

        return false;
    }

    /**
     * Gọi Gemini API để dịch hoặc viết tóm tắt tiếng Việt chuẩn mực thư viện (3-5 câu).
     *
     * @param  array<int, string>  $apiKeys
     */
    protected function generateVietnameseDescription(Book $book, array $apiKeys): ?string
    {
        $rawDescription = trim(strip_tags((string) $book->description));
        $isPlaceholder = $rawDescription === '' || str_contains(mb_strtolower($rawDescription, 'UTF-8'), 'đang cập nhật');

        if ($isPlaceholder) {
            $prompt = "Bạn là biên tập viên thư viện học thuật. Hãy viết một đoạn tóm tắt giới thiệu ngắn gọn, chính xác bằng tiếng Việt (chỉ 1 đoạn văn từ 3 đến 5 câu, văn phong chuẩn mực thư viện) cho cuốn sách sau:\n"
                ."- Tên sách: {$book->title}\n"
                ."- Tác giả: {$book->author}\n"
                .'Chỉ trả về đúng đoạn văn tóm tắt tiếng Việt, không thêm tiêu đề, không dấu ngoặc kép, không markdown.';
        } else {
            $prompt = "Bạn là biên tập viên thư viện học thuật. Hãy dịch (nếu là tiếng Anh/ngoại ngữ) và tóm gọn phần mô tả sau sang tiếng Việt tự nhiên, văn phong chuẩn mực thư viện (chỉ 1 đoạn văn súc tích từ 3 đến 5 câu, nêu bật nội dung cốt lõi và giá trị cuốn sách):\n"
                ."- Tên sách: {$book->title}\n"
                ."- Tác giả: {$book->author}\n"
                ."- Mô tả gốc: {$rawDescription}\n"
                .'Chỉ trả về đúng 1 đoạn văn tiếng Việt hoàn chỉnh, không thêm tiêu đề hay markdown.';
        }

        $models = array_unique([
            config('services.gemini.model') ?: 'gemini-flash-lite-latest',
            'gemini-flash-lite-latest',
            'gemini-flash-latest',
        ]);

        foreach ($apiKeys as $key) {
            foreach ($models as $model) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

                try {
                    $response = Http::withHeaders(['x-goog-api-key' => $key])
                        ->timeout(25)
                        ->post($url, [
                            'contents' => [
                                [
                                    'role' => 'user',
                                    'parts' => [['text' => $prompt]],
                                ],
                            ],
                            'generationConfig' => [
                                'temperature' => 0.3,
                                'maxOutputTokens' => 450,
                            ],
                        ]);

                    if ($response->successful()) {
                        $text = trim((string) ($response->json('candidates.0.content.parts.0.text') ?? ''));
                        if ($text !== '') {
                            return $text;
                        }
                    }

                    if (in_array($response->status(), [429, 503], true)) {
                        sleep(2);
                    }
                } catch (Throwable $e) {
                    // Thử key hoặc model tiếp theo nếu lỗi kết nối
                }
            }
        }

        return null;
    }
}
