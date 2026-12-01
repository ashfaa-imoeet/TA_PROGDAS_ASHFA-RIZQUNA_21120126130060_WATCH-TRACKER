<?php
require_once 'MediaItem.php';

class JournalManager {
    // [MODUL 1] Variabel, tipe data, dan array
    private array $catalog = [];
    private int $maxStackSize = 5;
    private int $maxQueueSize = 6;

    // [MODUL 4] Constructor method
    public function __construct() {
        $this->initCatalog();
        $this->initSessionData();
    }

    private function initCatalog(): void {
        $this->catalog = [
            new Movie(
                'm1', 'Whisper of the Heart', 'Cozy Fantasy', 1995, 4.9, '#ffd6e0', '🎻',
                'Shizuku menemukan buku perpustakaan dengan nama yang sama berulang kali dan mulai menulis kisah mimpinya sendiri.',
                'Yoshifumi Kondō', 111
            ),
            new Movie(
                'm2', 'Past Lives', 'Romance', 2023, 4.8, '#e2d4f0', '🌸',
                'Dua sahabat masa kecil dari Korea bertemu kembali di New York setelah terpisah puluhan tahun dan mempertanyakan takdir.',
                'Celine Song', 106
            ),
            new Movie(
                'm3', 'Kiki’s Delivery Service', 'Cozy Fantasy', 1989, 4.9, '#d4f0f0', '🧹',
                'Penyihir muda Kiki pindah ke kota tepi laut bersama kucing hitamnya dan membuka jasa antar paket dengan sapu terbang.',
                'Hayao Miyazaki', 103
            ),
            new Movie(
                'm4', 'Dune: Part Two', 'Sci-Fi', 2024, 4.7, '#fce1c5', '🏜️',
                'Paul Atreides bersatu dengan bangsa Fremen di gurun Arrakis untuk memperjuangkan masa depan planet mereka.',
                'Denis Villeneuve', 166
            ),
            new Movie(
                'm5', 'The Holdovers', 'Slice of Life', 2023, 4.6, '#d9ead3', '❄️',
                'Seorang guru sejarah yang galak terpaksa menemani murid bermasalah dan kepala koki sekolah selama libur Natal.',
                'Alexander Payne', 133
            ),
            new Book(
                'b1', 'Before the Coffee Gets Cold', 'Cozy Fantasy', 2015, 4.7, '#fff2cc', '☕',
                'Di sebuah kafe kecil di Tokyo, pengunjung bisa kembali ke masa lalu selama kopinya belum dingin—dengan aturan yang unik.',
                'Toshikazu Kawaguchi', 213
            ),
            new Book(
                'b2', 'The House in the Cerulean Sea', 'Cozy Fantasy', 2020, 4.9, '#cfe2f3', '🏡',
                'Petugas rahasia Linus Baker dikirim memeriksa panti asuhan terpencil penuh anak-anak ajaib dan menemukan arti keluarga.',
                'TJ Klune', 398
            ),
            new Book(
                'b3', 'Project Hail Mary', 'Sci-Fi', 2021, 4.9, '#ead1dc', '🚀',
                'Seorang guru sains terbangun sendirian di pesawat luar angkasa tanpa ingatan awal, lalu perlahan menyusun misi penyelamatan.',
                'Andy Weir', 476
            ),
            new Book(
                'b4', 'Beach Read', 'Romance', 2020, 4.5, '#f9cb9c', '🏖️',
                'Dua penulis beda genre saling menantang menulis karya di luar zona nyaman selama musim panas di tepi danau.',
                'Emily Henry', 361
            ),
            new Book(
                'b5', 'Days at the Morisaki Bookshop', 'Slice of Life', 2010, 4.6, '#d0e0e3', '📚',
                'Setelah patah hati, Takako tinggal di kamar atas toko buku bekas pamannya di Jimbocho dan pelan-pelan sembuh.',
                'Satoshi Yagisawa', 160
            ),
        ];
    }

    private function initSessionData(): void {
        if (!isset($_SESSION['users']) || !is_array($_SESSION['users'])) {
            $_SESSION['users'] = [
                'luna' => [
                    'password' => '12345',
                    'fav_genres' => ['Cozy Fantasy', 'Slice of Life'],
                    'logs' => [
                        ['id' => 'm1', 'title' => 'Whisper of the Heart', 'type' => 'Film', 'genre' => 'Cozy Fantasy', 'rating' => 5.0, 'note' => 'Hangat dan bikin semangat berkarya lagi.'],
                        ['id' => 'b1', 'title' => 'Before the Coffee Gets Cold', 'type' => 'Buku', 'genre' => 'Cozy Fantasy', 'rating' => 4.5, 'note' => 'Pas banget dibaca sambil minum teh hangat.']
                    ],
                    'undo_stack' => ['Mencatat: Before the Coffee Gets Cold'],
                    'up_next_queue' => ['Kiki’s Delivery Service', 'Days at the Morisaki Bookshop']
                ]
            ];
        }
    }

    // [MODUL 4] Method
    public function getCatalog(): array {
        return $this->catalog;
    }

    // [MODUL 3 & 4] Perulangan foreach + method
    public function findItemById(string $id): ?MediaItem {
        foreach ($this->catalog as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }
        return null;
    }

    // [MODUL 2 & 4] Pengkondisian if-else + method login/register
    public function loginOrRegister(string $username, string $password, array $selectedGenres = []): string {
        $user = strtolower(trim($username));
        if ($user === '' || $password === '') {
            return "Isi dulu nama pengguna dan kata sandinya ya!";
        }

        if (isset($_SESSION['users'][$user])) {
            if (($_SESSION['users'][$user]['password'] ?? '') === $password) {
                $_SESSION['current_user'] = $user;
                return "SUCCESS";
            } else {
                return "Kata sandinya kurang tepat untuk akun ini.";
            }
        } else {
            $_SESSION['users'][$user] = [
                'password' => $password,
                'fav_genres' => !empty($selectedGenres) ? $selectedGenres : ['Cozy Fantasy', 'Romance'],
                'logs' => [],
                'undo_stack' => [],
                'up_next_queue' => ['Whisper of the Heart']
            ];
            $_SESSION['current_user'] = $user;
            return "SUCCESS";
        }
    }

    // [MODUL 4 & 7] Mencatat judul pilihan + Stack Push (array_push)
    public function logEntry(string $username, string $itemId, float $rating, string $note): string {
        $item = $this->findItemById($itemId);
        if (!$item) return "Judul tidak ditemukan!";

        $entry = [
            'id' => $item->getId(),
            'title' => $item->getTitle(),
            'type' => $item->getType(),
            'genre' => $item->getGenre(),
            'rating' => $rating,
            'note' => trim($note) !== '' ? trim($note) : 'Belum ada catatan khusus, cuma lagi menikmati suasananya ✨'
        ];

        $_SESSION['users'][$username]['logs'][] = $entry;

        // [MODUL 7] Stack Push
        $stack = &$_SESSION['users'][$username]['undo_stack'];
        if (!is_array($stack)) {
            $stack = [];
        }
        if (count($stack) >= $this->maxStackSize) {
            array_shift($stack);
        }
        array_push($stack, "Mencatat: " . $item->getTitle());

        return "Berhasil menyimpan '{$item->getTitle()}' ke catatanmu!";
    }

    // [MODUL 4 & 7] Mencatat judul bebas + Stack Push (array_push)
    public function logCustomEntry(string $username, string $customTitle, string $type, string $genre, float $rating, string $note): string {
        $cleanTitle = trim($customTitle);
        if ($cleanTitle === '') {
            return "Ketik dulu judul film atau bukunya ya!";
        }

        $allowedTypes = ['Film', 'Buku', 'Series & Drakor'];
        $cleanType = in_array($type, $allowedTypes, true) ? $type : 'Film';
        $cleanGenre = trim($genre) !== '' ? trim($genre) : 'Slice of Life';

        $entry = [
            'id' => 'custom_' . uniqid(),
            'title' => $cleanTitle,
            'type' => $cleanType,
            'genre' => $cleanGenre,
            'rating' => $rating,
            'note' => trim($note) !== '' ? trim($note) : 'Belum ada catatan khusus, cuma lagi menikmati suasananya ✨'
        ];

        $_SESSION['users'][$username]['logs'][] = $entry;

        // [MODUL 7] Stack Push
        $stack = &$_SESSION['users'][$username]['undo_stack'];
        if (!is_array($stack)) {
            $stack = [];
        }
        if (count($stack) >= $this->maxStackSize) {
            array_shift($stack);
        }
        array_push($stack, "Mencatat: " . $cleanTitle);

        return "Berhasil menyimpan '{$cleanTitle}' ke catatanmu!";
    }

    // [MODUL 7] Stack Pop (LIFO): membatalkan catatan paling terakhir
    public function undoLastLog(string $username): string {
        $stack = &$_SESSION['users'][$username]['undo_stack'];
        $logs = &$_SESSION['users'][$username]['logs'];

        if (!is_array($stack) || !is_array($logs) || empty($stack) || empty($logs)) {
            return "Belum ada catatan terakhir yang bisa dibatalkan.";
        }

        array_pop($stack);
        $removedLog = array_pop($logs);
        return "Catatan '{$removedLog['title']}' yang paling baru sudah dibatalkan.";
    }

    // [MODUL 7] Queue Enqueue (FIFO): menambahkan judul ke belakang antrean
    public function addToUpNext(string $username, string $title): string {
        $queue = &$_SESSION['users'][$username]['up_next_queue'];
        if (!is_array($queue)) {
            $queue = [];
        }
        if (count($queue) >= $this->maxQueueSize) {
            return "Daftar Nanti sudah penuh (maksimal {$this->maxQueueSize} judul).";
        }
        if (in_array($title, $queue, true)) {
            return "'{$title}' sudah ada di Daftar Nanti.";
        }
        array_push($queue, $title);
        return "'{$title}' ditambahkan ke Daftar Nanti!";
    }

    // [MODUL 7] Queue Dequeue (FIFO): mengambil judul paling awal dari depan antrean
    public function startNextUp(string $username): string {
        $queue = &$_SESSION['users'][$username]['up_next_queue'];
        if (!is_array($queue) || empty($queue)) {
            return "Daftar Nanti masih kosong. Yuk tambahkan dari rekomendasi!";
        }
        $nextItem = array_shift($queue);
        return "Waktunya mulai '{$nextItem}' (diambil dari antrean paling awal)!";
    }

    // [MODUL 1, 2, 3, & 4] Filter, pengacakan, dan pengambilan rekomendasi
    public function getRecommendations(string $username, string $filter = 'recommended', bool $shuffle = false): array {
        if (!isset($_SESSION['users'][$username]) || !is_array($_SESSION['users'][$username])) {
            $_SESSION['users'][$username] = [
                'password' => '',
                'fav_genres' => ['Cozy Fantasy', 'Slice of Life'],
                'logs' => [],
                'undo_stack' => [],
                'up_next_queue' => []
            ];
        }

        $userData = $_SESSION['users'][$username];
        $favGenres = (isset($userData['fav_genres']) && is_array($userData['fav_genres']))
            ? $userData['fav_genres']
            : ['Cozy Fantasy', 'Slice of Life'];

        $logs = (isset($userData['logs']) && is_array($userData['logs']))
            ? $userData['logs']
            : [];

        $loggedTitles = array_column($logs, 'title');
        $results = [];

        foreach ($this->catalog as $item) {
            if (in_array($item->getTitle(), $loggedTitles, true)) {
                continue;
            }

            if ($filter === 'latest') {
                if ($item->getYear() >= 2021) {
                    $results[] = $item;
                }
            } elseif ($filter === 'top_rated') {
                if ($item->getPopularityScore() >= 4.8) {
                    $results[] = $item;
                }
            } else {
                if (in_array($item->getGenre(), $favGenres, true)) {
                    $results[] = $item;
                }
            }
        }

        if (empty($results)) {
            $results = $this->catalog;
        }

        if ($shuffle) {
            shuffle($results);
        }

        return array_slice($results, 0, 3);
    }
}

// [MODUL 3 & 4] Function + perulangan for
function renderStars(float $rating): string {
    $fullStars = (int) floor($rating);
    $output = "";
    for ($i = 1; $i <= 5; $i++) {
        $output .= ($i <= $fullStars) ? "★" : "☆";
    }
    return $output . " (" . number_format($rating, 1) . ")";
}

// [MODUL 2 & 4] Function + pengkondisian switch
function getMascotDialogue(string $mood): array {
    switch ($mood) {
        case 'logged':
            return ['face' => '(ﾉ◕ヮ◕)ﾉ*:･ﾟ✧', 'text' => "Asik! Cerita tadi sudah kusimpan rapi di buku catatanmu."];
        case 'undo':
            return ['face' => '(・_・;)ゞ', 'text' => "Siap, catatan paling terakhirmu sudah kutarik kembali."];
        case 'queue':
            return ['face' => '(｡•̀ᴗ-)✧', 'text' => "Sudah kumasukkan ke Daftar Nanti. Santai saja, dinikmati pelan-pelan ya!"];
        case 'shuffled':
            return ['face' => '٩(ˊᗜˋ*)و', 'text' => "Tadaa! Ini pilihan rekomendasi baru yang barusan kuacak buatmu."];
        default:
            return ['face' => '(づ｡◕‿‿◕｡)づ', 'text' => "Halo Daydreamer! Mau nonton film atau baca buku apa hari ini?"];
    }
}
?>