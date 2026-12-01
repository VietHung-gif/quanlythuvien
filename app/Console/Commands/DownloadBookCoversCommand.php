<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadBookCoversCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'books:download-covers';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tải toàn bộ ảnh bìa sách từ link online trong DB về lưu tại storage/app/public/books';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $books = Book::where(function ($q) {
            $q->where('cover_image', 'like', 'http://%')
                ->orWhere('cover_image', 'like', 'https://%');
        })->get();

        if ($books->isEmpty()) {
            $this->info('Không còn sách nào dùng link online cần tải.');

            return self::SUCCESS;
        }

        $this->info("Tìm thấy {$books->count()} cuốn sách dùng link online. Bắt đầu tải về thư mục storage/app/public/books/...");

        $downloaded = 0;
        $failed = 0;

        foreach ($books as $book) {
            $url = $book->cover_image;
            $imageData = $this->fetchImageBytes($url);

            // Nếu proxy wsrv.nl lỗi, thử tải trực tiếp từ tham số url gốc
            if ($imageData === null && str_contains($url, 'wsrv.nl/?url=')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                if (! empty($query['url'])) {
                    $imageData = $this->fetchImageBytes($query['url']);
                }
            }

            if ($imageData === null) {
                $failed++;

                continue;
            }

            $slug = Str::slug($book->title) ?: 'book';
            $slug = mb_substr($slug, 0, 60);
            $filename = "{$slug}-{$book->id}.{$imageData['ext']}";
            $relativePath = "books/{$filename}";

            Storage::disk('public')->put($relativePath, $imageData['body']);

            $book->cover_image = $relativePath;
            $book->save();

            $downloaded++;
        }

        $this->info("Hoàn tất! Đã lưu thành công {$downloaded} ảnh vào storage/app/public/books/ (Lỗi/bỏ qua: {$failed}).");

        return self::SUCCESS;
    }

    /**
     * Tải dữ liệu ảnh và kiểm tra định dạng hợp lệ.
     *
     * @return array{body: string, ext: string}|null
     */
    protected function fetchImageBytes(string $url): ?array
    {
        try {
            $response = Http::timeout(15)->get($url);

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();
            if (strlen($body) < 500) {
                return null;
            }

            $info = @getimagesizefromstring($body);
            if ($info === false) {
                return null;
            }

            $ext = match ($info[2] ?? IMAGETYPE_JPEG) {
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
                IMAGETYPE_GIF => 'gif',
                default => 'jpg',
            };

            return [
                'body' => $body,
                'ext' => $ext,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }
}
