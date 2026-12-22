<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'subject',
        'email_list_id',
        'template_id',
        'body',
        'track_click',
        'track_open',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'track_click' => 'boolean',
            'track_open' => 'boolean',
        ];
    }

    public function emailList()
    {
        return $this->belongsTo(EmailList::class);
    }

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function mails()
    {
        return $this->hasMany(CampaignMail::class);
    }
}
