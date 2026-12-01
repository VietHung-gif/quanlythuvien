<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;

class UpgradeBookCoversCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'books:upgrade-covers';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Quét và chuẩn hóa toàn bộ URL ảnh bìa Google Books trong cột cover_image (https, zoom=1, bỏ edge=curl)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $total = Book::whereNotNull('cover_image')->where('cover_image', '!=', '')->count();
        if ($total === 0) {
            $this->info('Không có bản ghi nào có cover_image cần kiểm tra.');

            return self::SUCCESS;
        }

        $this->info("Đang quét {$total} đầu sách trong bảng books...");
        $updated = 0;

        Book::whereNotNull('cover_image')
            ->where('cover_image', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($books) use (&$updated): void {
                foreach ($books as $book) {
                    $normalized = Book::normalizeExternalCoverUrl($book->cover_image);
                    if ($normalized !== $book->cover_image) {
                        $book->cover_image = $normalized;
                        $book->save();
                        $updated++;
                        $this->line("Đã chuẩn hóa #{$book->id}: {$book->title}");
                    }
                }
            });

        $this->info("Hoàn tất! Đã cập nhật {$updated} / {$total} đường dẫn ảnh bìa.");

        return self::SUCCESS;
    }
}
