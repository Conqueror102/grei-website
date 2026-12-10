<?php

namespace App\Models;

use App\Models\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SitePage extends Model
{
    use HasFactory;
    use HasPublication;

    protected $guarded = ['id'];

    protected $casts = ['content' => 'array', 'draft_data' => 'array', 'is_published' => 'boolean', 'archived_at' => 'datetime', 'published_at' => 'datetime', 'lock_version' => 'integer'];
}
