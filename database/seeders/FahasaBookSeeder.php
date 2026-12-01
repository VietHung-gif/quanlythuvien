<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FahasaBookSeeder extends Seeder
{
    /**
     * Nhập dữ liệu sách khai thác từ Fahasa vào bảng books.
     */
    public function run(): void
    {
        $jsonPath = database_path('data/fahasa_books.json');
        if (! file_exists($jsonPath)) {
            $this->command?->warn("Không tìm thấy file dữ liệu: {$jsonPath}");

            return;
        }

        $items = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($items)) {
            $this->command?->error('Dữ liệu fahasa_books.json không hợp lệ.');

            return;
        }

        // Xóa toàn bộ sách cũ (cascade sang các bảng liên quan) và reset ID về 1
        DB::table('books')->delete();
        DB::statement('ALTER TABLE books AUTO_INCREMENT = 1');

        $existingTitles = [];
        $existingIsbns = [];

        $now = now();
        $inserted = 0;

        foreach ($items as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $titleKey = mb_strtolower($title, 'UTF-8');
            if (isset($existingTitles[$titleKey])) {
                continue;
            }

            $isbn = isset($item['isbn']) ? trim((string) $item['isbn']) : null;
            if ($isbn === '' || ($isbn !== null && isset($existingIsbns[$isbn]))) {
                $isbn = null;
            }

            $quantity = random_int(8, 25);

            DB::table('books')->insert([
                'category_id' => (int) ($item['category_id'] ?? 1),
                'title' => mb_substr($title, 0, 255, 'UTF-8'),
                'author' => mb_substr((string) ($item['author'] ?? 'Nhiều tác giả'), 0, 255, 'UTF-8'),
                'isbn' => $isbn,
                'publisher' => mb_substr((string) ($item['publisher'] ?? 'NXB Tổng hợp'), 0, 255, 'UTF-8'),
                'publish_year' => (int) ($item['publish_year'] ?? 2024),
                'description' => (string) ($item['description'] ?? ''),
                'cover_image' => mb_substr((string) ($item['cover_image'] ?? ''), 0, 255, 'UTF-8'),
                'quantity' => $quantity,
                'available_copies' => $quantity,
                'status' => 'in_stock',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $existingTitles[$titleKey] = true;
            if ($isbn !== null) {
                $existingIsbns[$isbn] = true;
            }
            $inserted++;
        }

        $this->command?->info("Đã nhập thành công {$inserted} cuốn sách mới từ Fahasa.");
    }
}
