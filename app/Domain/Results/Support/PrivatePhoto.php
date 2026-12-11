<?php

namespace App\Domain\Results\Support;

use App\Domain\Results\Models\Result;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Guarda a foto no disco privado já tratada:
 *   - gira conforme a orientação da câmera;
 *   - reduz para no máximo 1600 px no lado maior (2400 px nos antes/depois, que ainda recebem zoom na montagem);
 *   - regrava em JPEG, o que APAGA o EXIF (localização GPS, modelo do celular, data).
 *
 * Para a landing existe ainda uma cópia leve (no máximo 900 px, ~100 KB), criada no primeiro acesso:
 * a foto aparece com no máximo 365 px de largura, e decodificar a original no celular trava o carrossel.
 */
class PrivatePhoto
{
    private const MAX_SIDE = 1600;

    /** Antes/depois: mais resolução para aproximar uma foto tirada de longe sem pixelizar. */
    public const RESULT_MAX_SIDE = 2400;

    private const QUALITY = 85;

    private const SITE_MAX_SIDE = 900;

    private const SITE_QUALITY = 80;

    /**
     * Caminho da cópia leve de uma foto (muda junto com o arquivo original, que tem nome aleatório).
     */
    public static function siteVariantPath(string $path): string
    {
        return 'results/site/'.sha1($path).'.jpg';
    }

    /**
     * Devolve a cópia leve da foto para a landing, criando na primeira vez.
     * Se não der para gerar (sem GD, formato não suportado), devolve a original.
     */
    public function siteVersion(string $path): string
    {
        $disk = Storage::disk(Result::DISK);
        $variant = self::siteVariantPath($path);

        if ($disk->exists($variant)) {
            return $variant;
        }

        $image = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) $disk->get($path)) : false;

        if (! $image instanceof GdImage) {
            return $path;
        }

        ob_start();
        imagejpeg($this->resize($image, self::SITE_MAX_SIDE), null, self::SITE_QUALITY);
        $disk->put($variant, (string) ob_get_clean());

        return $variant;
    }

    /**
     * @param  string  $folder  pasta no disco privado ("results" para antes/depois, "reviews" para as fotos dos depoimentos)
     * @param  int  $maxSide  lado maior, em pixels
     */
    public function store(UploadedFile $file, string $folder = 'results', int $maxSide = self::MAX_SIDE): string
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('A extensão GD do PHP é necessária para tratar as fotos.');
        }

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image instanceof GdImage) {
            throw new RuntimeException('Não foi possível ler a imagem.');
        }

        $image = $this->resize($this->orient($image, $file), $maxSide);

        ob_start();
        imagejpeg($image, null, self::QUALITY);
        $jpeg = (string) ob_get_clean();

        $path = $folder.'/'.Str::random(40).'.jpg';
        Storage::disk(Result::DISK)->put($path, $jpeg);

        return $path;
    }

    private function orient(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function resize(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $maxSide / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));

        return $resized instanceof GdImage ? $resized : $image;
    }
}
