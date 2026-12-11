<?php

namespace App\Http\Controllers\Site;

use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto de uma conversa de depoimento na landing: só se a avaliação estiver aprovada E autorizada.
 * Serve a cópia leve (PrivatePhoto::siteVersion). Cache curto, para tirar do ar rápido.
 */
class PublicReviewPhotoController extends Controller
{
    public function __invoke(Review $review, int $index, PrivatePhoto $photos): StreamedResponse
    {
        abort_unless(Review::query()->publishable()->whereKey($review->id)->exists(), 404);

        $path = $review->photoAt($index);
        abort_unless($path !== null && Storage::disk(Result::DISK)->exists($path), 404);

        return Storage::disk(Result::DISK)->response($photos->siteVersion($path), headers: ['Cache-Control' => 'public, max-age=300']);
    }
}
