<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Services;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

final class FreeCases
{
    public const COVERS = ['crate', 'bronze', 'silver', 'gold', 'crystal', 'night', 'miner', 'summer', 'coins'];
    public const DEFAULT_SETTINGS = ['guests' => true, 'counts' => true, 'feed' => true, 'feed_limit' => 12, 'enabled' => true, 'title' => '', 'subtitle' => '', 'sort' => ''];

    public static function isCustom(string $name): bool
    {
        return preg_match('/^img-[0-9a-f]{64}$/D', $name) === 1
            && is_file(storage_path('app/cases/art/' . $name . '.webp'));
    }

    public static function upload(UploadedFile $file): string
    {
        if (!$file->isValid() || $file->getSize() > 3145728) {
            throw new InvalidArgumentException('Image upload failed.');
        }
        $info = @getimagesize($file->getPathname());
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || max($info[0], $info[1]) > 4096 || $info[0]*$info[1] > 8000000) {
            throw new InvalidArgumentException('Invalid image.');
        }
        $image = @imagecreatefromstring(file_get_contents($file->getPathname()));
        if (!$image) {
            throw new InvalidArgumentException('Invalid image.');
        }
        $dir = storage_path('app/cases/art');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Cover directory unavailable.');
        }
        $tmp = tempnam($dir, 'upload');
        try {
            imagepalettetotruecolor($image);
            imagesavealpha($image, true);
            if (!imagewebp($image, $tmp, 90) || !filesize($tmp)) {
                throw new RuntimeException('Image encoding failed.');
            }
            $name = 'img-' . hash_file('sha256', $tmp);
            if (!rename($tmp, "$dir/$name.webp")) {
                throw new RuntimeException('Cover storage failed.');
            }
            return $name;
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
    }

    public static function saveCategory(string $title, int $order, bool $visible): void
    {
        $title = trim($title);
        if ($title === '' || mb_strlen($title) > 48 || $order < 0 || $order > 9999) {
            throw new InvalidArgumentException('Invalid category.');
        }
        self::change(static function (array &$state) use ($title, $order, $visible): void {
            $state['categories'][$title] = ['order' => $order, 'visible' => $visible];
        });
    }

    public static function saveSettings(bool $guests, bool $counts, bool $feed, int $limit, bool $enabled = true, string $title = "", string $subtitle = "", string $sort = ""): void
    {
        $title = trim($title);
        $subtitle = trim($subtitle);
        if (mb_strlen($title) > 80 || mb_strlen($subtitle) > 200 || !in_array($sort, ['', 'popular', 'new'], true)) {
            throw new InvalidArgumentException('Invalid catalog settings.');
        }
        if ($limit < 1 || $limit > 50) {
            throw new InvalidArgumentException('Invalid feed limit.');
        }
        self::change(static function (array &$state) use ($guests, $counts, $feed, $limit, $enabled, $title, $subtitle, $sort): void {
            $state['settings'] = compact('enabled', 'title', 'subtitle', 'sort') + ['guests' => $guests, 'counts' => $counts, 'feed' => $feed, 'feed_limit' => $limit];
        });
    }

    public static function read(): array
    {
        $file = storage_path('app/cases/state.json');
        return is_file($file)
            ? json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR)
            : ['cases' => [], 'collections' => []];
    }

    public static function create(string $title, string $lines, string $cover = '', string $category = '', string $id = '', string $description = '', string $starts = '', string $ends = '', array $presentation = []): void
    {
        $title = trim($title);
        $names = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/u', $lines) ?: []), 'strlen')));
        if ($title === '' || mb_strlen($title) > 80 || count($names) > 20) {
            throw new InvalidArgumentException('Invalid case.');
        }
        $rewards = [];
        foreach ($names as $name) {
            if (mb_strlen($name) > 80) {
                throw new InvalidArgumentException('Invalid collectible title.');
            }
            $rewards[] = ['id' => count($rewards), 'title' => $name, 'weight' => 1];
        }
        $cover = trim($cover);
        $category = trim($category);
        if (mb_strlen($category) > 48) {
            throw new InvalidArgumentException('Invalid category.');
        }
        if ($cover !== '' && !in_array($cover, self::COVERS, true) && !self::isCustom($cover) && (strlen($cover) > 500 || !str_starts_with($cover, 'https://') || !filter_var($cover, FILTER_VALIDATE_URL))) {
            throw new InvalidArgumentException('Invalid cover URL.');
        }
        $description = trim($description);
        $start = self::scheduleTime($starts);
        $end = self::scheduleTime($ends);
        if (mb_strlen($description) > 1000 || ($start !== null && $end !== null && $start >= $end)) {
            throw new InvalidArgumentException('Invalid case details.');
        }
        $slug = trim($presentation['slug'] ?? '');
        $color = $presentation['color'] ?? '';
        $order = $presentation['order'] ?? 0;
        if (($slug !== '' && !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) || strlen($slug) > 64
            || ($color !== '' && !preg_match('/\A#[a-fA-F0-9]{6}\z/', $color)) || $order < 0 || $order > 9999) {
            throw new InvalidArgumentException('Invalid case presentation.');
        }
        self::change(static function (array &$state) use ($title, $rewards, $cover, $category, $id, $description, $starts, $ends, $start, $end, $slug, $color, $order): void {
            $case = $id === '' ? null : ($state['cases'][$id] ?? null);
            if ($id !== '' && ($case === null || !in_array($case['status'] ?? 'published', ['draft', 'paused'], true))) {
                throw new InvalidArgumentException('Only drafts and paused cases can be edited.');
            }
            if ($id === '' && $slug !== '') {
                foreach ($state['cases'] as $key => $other) {
                    if ($slug === (string) $key || $slug === ($other['slug'] ?? null)) {
                        throw new InvalidArgumentException('Case address already exists.');
                    }
                }
            }
            $state['cases'][$id === '' ? bin2hex(random_bytes(12)) : $id] = array_replace($case ?? [], [
                'title' => $title,
                'rewards' => $rewards,
                'status' => $case['status'] ?? 'draft',
                'cover' => $cover,
                'category' => $category,
                'description' => $description,
                'starts' => $starts,
                'ends' => $ends,
                'start_at' => $start,
                'end_at' => $end,
                'slug' => $id === '' ? $slug : ($case['slug'] ?? ''),
                'color' => $color,
                'order' => $order,
            ]);
        });
    }

    private static function scheduleTime(string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new \DateTimeZone('Europe/Kyiv'));
        if ($time === false || $time->format('Y-m-d\TH:i') !== $value) {
            throw new InvalidArgumentException('Invalid case schedule.');
        }
        return $time->getTimestamp();
    }

    public static function isOpen(array $case): bool
    {
        $now = time();
        return ($case['status'] ?? 'published') === 'published'
            && (!isset($case['start_at']) || $case['start_at'] <= $now)
            && (!isset($case['end_at']) || $case['end_at'] > $now);
    }

    public static function status(string $id, string $next): void
    {
        self::change(static function (array &$state) use ($id, $next): void {
            $case = $state['cases'][$id] ?? null;
            $allowed = [
                'draft' => ['published', 'archived'],
                'published' => ['paused', 'archived'],
                'paused' => ['published', 'archived'],
            ];
            if ($next === 'published' && empty($case['rewards'])) {
                throw new InvalidArgumentException('Incomplete collection.');
            }
            if ($case === null || !in_array($next, $allowed[$case['status'] ?? 'published'] ?? [], true)) {
                throw new InvalidArgumentException('Invalid case transition.');
            }
            $state['cases'][$id]['status'] = $next;
        });
    }

    public static function open(int $buyer, string $id, string $choice): string
    {
        return self::change(static function (array &$state) use ($buyer, $id, $choice): string {
            if (isset($state['collections'][$buyer][$id])) {
                return 'existing';
            }
            $case = $state['cases'][$id] ?? null;
            if (!($state['settings']['enabled'] ?? true) || $case === null || !self::isOpen($case)) {
                return 'unavailable';
            }
            if (!in_array($choice, array_column($case['rewards'], 'title'), true)) {
                return 'unavailable';
            }
            $state['collections'][$buyer][$id] = ['case' => $case['title'], 'reward' => $choice, 'date' => gmdate(DATE_ATOM)];
            return 'opened';
        });
    }

    private static function change(callable $apply): mixed
    {
        $directory = storage_path('app/cases');
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not prepare case storage.');
        }
        $lock = fopen($directory . '/state.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Could not open case lock.');
        }
        $temporary = null;
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock case storage.');
            }
            $state = self::read();
            $result = $apply($state);
            $json = json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $temporary = tempnam($directory, 'cases-');
            if ($temporary === false || file_put_contents($temporary, $json) !== strlen($json) || !rename($temporary, $directory . '/state.json')) {
                throw new RuntimeException('Could not save case storage.');
            }
            return $result;
        } finally {
            if (is_string($temporary) && is_file($temporary)) {
                unlink($temporary);
            }
            fclose($lock);
        }
    }
}
