<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CleanInvalidBooksCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'books:clean-invalid {--dry-run : Chạy thử kiểm tra và liệt kê sách vi phạm mà không xóa khỏi database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Lọc và xóa các sách thiếu tên, không rõ tác giả hoặc ảnh bìa bị lỗi/trống khỏi bảng books';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $total = Book::count();

        if ($total === 0) {
            $this->info('Bảng books hiện đang trống.');

            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Bắt đầu kiểm tra {$total} cuốn sách trong bảng books...");

        $hasBorrowRecords = Schema::hasTable('borrow_records');
        $hasBorrowDetails = Schema::hasTable('borrow_details');

        $deletedCount = 0;
        $skippedFkCount = 0;
        $keptCount = 0;

        Book::orderBy('id')->chunkById(100, function ($books) use (
            $dryRun,
            $hasBorrowRecords,
            $hasBorrowDetails,
            &$deletedCount,
            &$skippedFkCount,
            &$keptCount
        ): void {
            foreach ($books as $book) {
                $reason = $this->validateBook($book);

                if ($reason === null) {
                    $keptCount++;

                    continue;
                }

                // Kiểm tra khóa ngoại trong bảng mượn sách trước khi xóa
                $inUse = ($hasBorrowRecords && DB::table('borrow_records')->where('book_id', $book->id)->exists())
                    || ($hasBorrowDetails && DB::table('borrow_details')->where('book_id', $book->id)->exists());

                if ($inUse) {
                    $skippedFkCount++;
                    $this->warn("[Giữ lại - Đang có dữ liệu mượn ID #{$book->id}] \"{$book->title}\" | Lý do vi phạm: {$reason}");

                    continue;
                }

                if ($dryRun) {
                    $this->line("[Sẽ xóa ID #{$book->id}] \"{$book->title}\" | Lý do: {$reason}");
                } else {
                    $book->delete();
                    $this->error("[Xóa ID #{$book->id}] \"{$book->title}\" | Lý do: {$reason}");
                }

                $deletedCount++;
            }
        });

        $this->newLine();
        $actionLabel = $dryRun ? 'Sẽ xóa (Dry-Run)' : 'Đã xóa';
        $this->info("Thống kê hoàn tất -> Giữ lại: {$keptCount} | {$actionLabel}: {$deletedCount} | Bỏ qua do có phiếu mượn (FK): {$skippedFkCount}");

        return self::SUCCESS;
    }

    /**
     * Kiểm tra các điều kiện hợp lệ của một cuốn sách. Trả về chuỗi lý do nếu vi phạm, null nếu hợp lệ.
     */
    protected function validateBook(Book $book): ?string
    {
        $title = mb_strtolower(trim((string) $book->title), 'UTF-8');
        $invalidTitles = ['', 'chưa cập nhật', 'untitled', 'no title'];

        if (in_array($title, $invalidTitles, true)) {
            return 'Thiếu hoặc không hợp lệ tên sách';
        }

        $author = mb_strtolower(trim((string) $book->author), 'UTF-8');
        $invalidAuthors = ['', 'đang cập nhật', 'chưa cập nhật', 'unknown', 'unknown author', 'anonymous', 'n/a', 'khuyết danh'];

        if (in_array($author, $invalidAuthors, true)) {
            return 'Thiếu hoặc không rõ tác giả';
        }

        $cover = trim((string) $book->cover_image);
        if ($cover === '') {
            return 'Thiếu đường dẫn ảnh bìa (null/rỗng)';
        }

        if (str_starts_with($cover, 'http://') || str_starts_with($cover, 'https://')) {
            return $this->validateRemoteImage($cover);
        }

        $relativePath = ltrim($cover, '/');
        if (! Storage::disk('public')->exists($relativePath)) {
            return "File ảnh cục bộ không tồn tại ({$relativePath})";
        }

        $fileSize = Storage::disk('public')->size($relativePath);
        if ($fileSize < 3072) {
            return "Ảnh cục bộ quá nhẹ ({$fileSize} bytes < 3KB - nghi ngờ ảnh lỗi/rỗng)";
        }

        return null;
    }

    /**
     * Gửi HTTP request kiểm tra ảnh online (200 OK, Content-Type image/*, dung lượng >= 3KB).
     */
    protected function validateRemoteImage(string $url): ?string
    {
        try {
            $response = Http::timeout(10)->get($url);

            if (! $response->successful()) {
                return "Link ảnh online lỗi HTTP {$response->status()}";
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            if (! str_starts_with($contentType, 'image/')) {
                return "Content-Type không phải ảnh ({$contentType})";
            }

            $size = strlen($response->body());
            if ($size < 3072) {
                return "Ảnh online quá nhẹ ({$size} bytes < 3KB - dấu hiệu ảnh giữ chỗ Google Books)";
            }

            return null;
        } catch (Throwable $e) {
            return 'Không thể kết nối kiểm tra URL ảnh online';
        }
    }
}
