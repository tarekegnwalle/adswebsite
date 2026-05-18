<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ad extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'description',
        'price',
        'is_negotiable',
        'location',
        'phone',
        'email',
        'images',
        'status',
        'premium_type',
        'views',
        'specifications'
    ];

    protected $casts = [
        'images' => 'array',
        'price' => 'decimal:2',
        'is_negotiable' => 'boolean',
        'views' => 'integer',
        'specifications' => 'array'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
