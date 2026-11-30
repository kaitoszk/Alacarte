<?php

namespace App\Actions\Image;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * アップロード画像を公開してよい JPEG に作り直して保存する。
 * GD で描き直すので EXIF（撮影場所の GPS など）は残らない。長辺が MAX_LONG_SIDE を超える分だけ縮小する。
 *
 * 読み込めない画像があったときに途中まで保存されないよう、変換（convert）と保存（store）を分けている。
 */
class StoreUploadedImageAction
{
    public const MAX_LONG_SIDE = 1600;

    public const JPEG_QUALITY = 85;

    /**
     * @param  string  $attribute  読み込めなかったときにエラーを付ける入力項目（例: steps.0.images.1）
     * @return string JPEG のバイナリ
     *
     * @throws ValidationException
     */
    public function convert(UploadedFile $file, string $attribute): string
    {
        $path = $file->getRealPath();
        // 壊れたファイルやアニメーション WebP は GD で開けない。警告を例外にせず、入力エラーとして返す
        $source = $path === false ? false : @imagecreatefromstring((string) file_get_contents($path));

        if ($source === false) {
            throw ValidationException::withMessages([
                $attribute => '画像を読み込めませんでした。別の画像を選んでください。',
            ]);
        }

        // 先に縮小してから向きを直す（大きいまま回転すると、展開した画像がもう1枚分メモリに載るため）
        $image = $this->resizeOntoWhite($source);
        unset($source);

        $image = $this->applyOrientation($image, $this->orientation($path));

        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);

        return (string) ob_get_clean();
    }

    /**
     * convert() で作った JPEG を public ディスクに保存し、パスを返す。
     */
    public function store(string $jpeg, string $directory): string
    {
        $path = $directory.'/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    /**
     * 長辺が上限を超える分だけ縮小する（拡大はしない）。
     * JPEG は透明を表せないので、透明な部分は白で塗る。
     */
    private function resizeOntoWhite(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_LONG_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    /**
     * EXIF の Orientation（1〜8）。読めないとき・JPEG 以外は 1（補正なし）。
     */
    private function orientation(string|false $path): int
    {
        if ($path === false || ! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && is_int($exif['Orientation'] ?? null) ? $exif['Orientation'] : 1;
    }

    /**
     * Orientation に従って画像を正しい向きにする（imagerotate は反時計回り）。
     */
    private function applyOrientation(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [5, 6, 7, 8], true)) {
            $image = imagerotate($image, $orientation === 8 ? 90 : -90, 0) ?: $image;
        } elseif ($orientation === 3) {
            $image = imagerotate($image, 180, 0) ?: $image;
        }

        match ($orientation) {
            2, 5 => imageflip($image, IMG_FLIP_HORIZONTAL),
            4, 7 => imageflip($image, IMG_FLIP_VERTICAL),
            default => null,
        };

        return $image;
    }
}
