<?php

namespace App\Http\Controllers\Site;

use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto de antes/depois na landing: só se estiver APROVADA e com autorização assinada.
 * Serve a cópia leve (PrivatePhoto::siteVersion), não a original. Cache curto, para uma revogação sair do ar rápido.
 */
class PublicResultPhotoController extends Controller
{
    public function __invoke(Result $result, string $side, PrivatePhoto $photos): StreamedResponse
    {
        abort_unless($result->status === ResultStatus::Approved && $result->isAuthorized(), 404);

        $path = $side === 'antes' ? $result->before_path : $result->after_path;
        abort_unless(Storage::disk(Result::DISK)->exists($path), 404);

        return Storage::disk(Result::DISK)->response($photos->siteVersion($path), headers: ['Cache-Control' => 'public, max-age=300']);
    }
}
