<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectImageService
{
    // 公開前の制作物も入るため、URLだけで開ける公開フォルダには置かない。
    private const DISK = 'local';

    private const DIRECTORY = 'projects/covers';

    public function store(UploadedFile $image): string
    {
        $path = $image->store(
            self::DIRECTORY,
            self::DISK
        );

        if ($path === false) {
            throw new RuntimeException(
                '案件画像の保存に失敗しました。'
            );
        }

        return $path;
    }

    public function exists(?string $path): bool
    {
        return $path !== null
            && preg_match('#\A'.self::DIRECTORY.'/[A-Za-z0-9][A-Za-z0-9._-]*\z#', $path) === 1
            && Storage::disk(self::DISK)->exists($path);
    }

    public function response(string $path): StreamedResponse
    {
        return Storage::disk(self::DISK)->response($path, headers: [
            'Cache-Control' => 'private, no-cache',
            'ETag' => '"'.md5($path).'"',
        ]);
    }

    public function delete(?string $path): bool
    {
        if ($path === null || $path === '') {
            return true;
        }

        if (
            ! str_starts_with(
                $path,
                self::DIRECTORY.'/'
            )
        ) {
            Log::warning(
                '管理対象外の案件画像パスの削除を拒否しました。',
                [
                    'path' => $path,
                ]
            );

            return false;
        }

        $deleted = Storage::disk(self::DISK)
            ->delete($path);

        if (! $deleted) {
            Log::warning(
                '案件画像の削除に失敗しました。',
                [
                    'disk' => self::DISK,
                    'path' => $path,
                ]
            );
        }

        return $deleted;
    }
}
