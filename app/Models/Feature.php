<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Feature extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'title',
        'description',
        'icon',
        'link',
        'sort_order',
        'status'
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'status' => 'integer'
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('feature')->singleFile();
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(368)->height(232)->keepOriginalImageFormat()->sharpen(10);
        $this->addMediaConversion('cover')->width(1920)->height(400)->keepOriginalImageFormat()->sharpen(10);
    }
}
