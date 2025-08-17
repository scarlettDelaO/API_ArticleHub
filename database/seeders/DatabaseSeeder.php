<?php

namespace Database\Seeders;


// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\User;
use App\Models\Image;
use App\Models\Article;

class DatabaseSeeder extends Seeder
{
    
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        //Article::factory(40)->create();

        $users = User::factory(15)->create();

        $users->each(function ($user) {
            Image::factory()->create([
                'imageable_id' => $user->id,
                'imageable_type' => User::class,
            ]);
        });


        $articles = Article::factory(10)->create();

        $articles->each(function ($article) {
            Image::factory(4)->create([
                'imageable_id' => $article->id,
                'imageable_type' => Article::class,
            ]);
        });


        
    }
}
