<?php

namespace App\Domain\Marketing\Models;

use App\Domain\Marketing\Enums\PostChannel;
use App\Domain\Marketing\Enums\PostStatus;
use App\Policies\MarketingPostPolicy;
use Database\Factories\MarketingPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Item do calendário de conteúdo.
 */
#[UseFactory(MarketingPostFactory::class)]
#[UsePolicy(MarketingPostPolicy::class)]
#[Fillable(['title', 'channel', 'status', 'scheduled_on', 'caption', 'link', 'created_by'])]
class MarketingPost extends Model
{
    /** @use HasFactory<MarketingPostFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => PostChannel::class,
            'status' => PostStatus::class,
            'scheduled_on' => 'immutable_date',
        ];
    }
}
