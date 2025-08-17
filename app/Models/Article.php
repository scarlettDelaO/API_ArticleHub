<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    /** @use HasFactory<\Database\Factories\ArticleFactory> */
    use HasFactory;
    
    protected $fillable = [
        'name', 
        'description', 
        'price'
    ];
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'price' => 'decimal:2',
        ];
    }
    

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class,'imageable');
    }

    
    public function user():BelongsTo{
        return $this->belongsTo(User::class);
    }
       

}
