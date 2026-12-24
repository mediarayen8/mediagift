<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsitePersonalization extends Model
{
    use HasFactory;

    protected $fillable = [
        'generated_website_id', 'sender_name', 'recipient_name',
        'gift_title', 'message_content', 'media_gallery',
        'component_configs', 'passcode'
    ];

    protected $casts = [
        'media_gallery' => 'array',
        'component_configs' => 'array',
    ];

    public function generatedWebsite()
    {
        return $this->belongsTo(GeneratedWebsite::class);
    }
}
