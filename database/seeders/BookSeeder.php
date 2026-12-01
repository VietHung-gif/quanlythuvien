<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Tải tự động hơn 700+ cuốn sách đa dạng qua Google Books API (kèm fallback Open Library).
     */
    public function run(): void
    {
        // Danh sách 20 từ khóa / chủ đề đa dạng để gom đủ 700+ cuốn sách
        $keywords = [
            'PHP', 'Laravel', 'Lập trình web', 'Cơ sở dữ liệu', 'Bảo mật thông tin',
            'Toán học', 'Vật lý', 'Khoa học', 'Lịch sử thế giới', 'Lịch sử Việt Nam',
            'Tiểu thuyết', 'Tâm lý học', 'Kỹ năng sống', 'Kinh tế', 'Marketing',
            'Thiết kế đồ họa', 'Trí tuệ nhân tạo', 'Mạng máy tính', 'Tiếng Anh', 'Văn học',
        ];

        $apiKey = env('GOOGLE_BOOKS_API_KEY') ?: config('services.google_books.key');
        $totalCreated = 0;

        $this->command->info('=== BẮT ĐẦU TỰ ĐỘNG THU THẬP 700+ ĐẦU SÁCH CHO THƯ VIỆN ===');

        foreach ($keywords as $index => $keyword) {
            $step = $index + 1;
            $this->command->info("[{$step}/20] Đang lấy sách cho chủ đề: {$keyword}...");

            // 1. Đảm bảo chủ đề có trong bảng categories (foreign key bắt buộc của books)
            $category = Category::firstOrCreate(
                ['name' => $keyword],
                ['description' => "Tuyển tập sách và tài liệu chuyên ngành về {$keyword}."]
            );

            $keywordCreated = 0;
            $booksData = [];

            // 2. Thử gọi Google Books API (tối đa 40 kết quả)
            $googleParams = [
                'q' => $keyword,
                'maxResults' => 40,
                'printType' => 'books',
            ];
            if (! empty($apiKey)) {
                $googleParams['key'] = $apiKey;
            }

            try {
                $response = Http::withoutVerifying()
                    ->timeout(12)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Laravel-Library/1.0',
                    ])
                    ->get('https://www.googleapis.com/books/v1/volumes', $googleParams);

                if ($response->successful()) {
                    $items = $response->json('items') ?? [];
                    foreach ($items as $item) {
                        $info = $item['volumeInfo'] ?? [];
                        $title = mb_substr(trim($info['title'] ?? ''), 0, 255);
                        if (empty($title)) {
                            continue;
                        }

                        $author = mb_substr(trim($info['authors'][0] ?? 'Nhiều tác giả'), 0, 255);
                        $description = $info['description'] ?? "Tác phẩm {$title} thuộc chuyên đề {$keyword}.";
                        $publisher = mb_substr(trim($info['publisher'] ?? 'NXB Tổng Hợp'), 0, 255);

                        $publishYear = 2024;
                        if (isset($info['publishedDate']) && preg_match('/^\d{4}/', $info['publishedDate'], $matches)) {
                            $publishYear = (int) $matches[0];
                        }

                        $cover = $info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? null;
                        if ($cover) {
                            $cover = mb_substr(str_replace('http://', 'https://', $cover), 0, 255);
                        }

                        $booksData[] = [
                            'title' => $title,
                            'author' => $author,
                            'publisher' => $publisher,
                            'publish_year' => $publishYear,
                            'description' => $description,
                            'cover_image' => $cover,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                $this->command->warn("  * Google Books API: {$e->getMessage()}");
            }

            // 3. Fallback: Nếu Google Books bị giới hạn (429) hoặc trả về ít hơn 10 cuốn, dùng Open Library bổ sung
            if (count($booksData) < 10) {
                try {
                    $openLib = Http::withoutVerifying()
                        ->timeout(10)
                        ->get('https://openlibrary.org/search.json', [
                            'q' => $keyword,
                            'limit' => 40,
                        ]);

                    if ($openLib->successful()) {
                        $docs = $openLib->json('docs') ?? [];
                        foreach ($docs as $doc) {
                            $title = mb_substr(trim($doc['title'] ?? ''), 0, 255);
                            if (empty($title)) {
                                continue;
                            }

                            $author = mb_substr(trim($doc['author_name'][0] ?? 'Nhiều tác giả'), 0, 255);
                            $publisher = mb_substr(trim($doc['publisher'][0] ?? 'NXB Tri Thức'), 0, 255);
                            $publishYear = isset($doc['first_publish_year']) ? (int) $doc['first_publish_year'] : rand(2018, 2024);
                            if ($publishYear < 1000 || $publishYear > 2030) {
                                $publishYear = 2024;
                            }
                            $cover = isset($doc['cover_i']) ? "https://covers.openlibrary.org/b/id/{$doc['cover_i']}-L.jpg" : null;
                            $description = "Cuốn sách {$title} của tác giả {$author}, tài liệu học tập và nghiên cứu về {$keyword}.";

                            $booksData[] = [
                                'title' => $title,
                                'author' => $author,
                                'publisher' => $publisher,
                                'publish_year' => $publishYear,
                                'description' => $description,
                                'cover_image' => $cover,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    $this->command->warn("  * OpenLibrary fallback: {$e->getMessage()}");
                }
            }

            // 4. Lưu từng cuốn vào Database (kiểm tra chống trùng lặp tiêu đề)
            foreach ($booksData as $b) {
                if (Book::where('title', $b['title'])->exists()) {
                    continue;
                }

                $qty = rand(5, 20);
                Book::create([
                    'category_id' => $category->id,
                    'title' => $b['title'],
                    'author' => $b['author'],
                    'publisher' => $b['publisher'],
                    'publish_year' => $b['publish_year'],
                    'description' => $b['description'],
                    'cover_image' => $b['cover_image'],
                    'quantity' => $qty,
                    'available_copies' => $qty,
                ]);

                $keywordCreated++;
                $totalCreated++;
            }

            $this->command->info("  -> Đã thêm mới {$keywordCreated} cuốn sách cho chủ đề [{$keyword}].");

            // Dừng 1 giây trước khi gọi chủ đề tiếp theo để tránh bị hạn chế tần suất
            sleep(1);
        }

        $grandTotal = Book::count();
        $this->command->info("=== HOÀN TẤT SEEDER! ĐÃ THÊM MỚI {$totalCreated} CUỐN SÁCH ===");
        $this->command->info("Tổng số lượng đầu sách hiện có trong cơ sở dữ liệu: {$grandTotal} cuốn.");
    }
}
