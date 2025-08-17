<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Article;
use App\Models\Image;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\ArticleCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ArticleController extends Controller
{
    /**
     * Mostrar todos los artículos con imágenes.
     */
    public function index()
    {
        return new ArticleCollection(Article::with('images')->where('status', 1)->get());
    }

    /**
     * Mostrar un solo artículo con imágenes.
     */
    public function show(string $id)
    {
        return new ArticleResource(Article::with('images')->where('status', 1)->findOrFail($id));
    }

    /**
     * Crear un nuevo artículo con hasta 10 imágenes.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'image' => 'required|array|min:1|max:10',
            'image.*' => 'image|max:50048',
        ]);

        // ✅ Asociar el artículo al usuario autenticado para que la policy funcione
        $article = new Article([
            'name'        => $request->input('name'),
            'description' => $request->input('description'),
            'price'       => $request->input('price'),
        ]);
        $article->user()->associate($request->user());
        $article->save();

        foreach ($request->file('image') as $img) {
            $path = $img->store('imagenes', 'public');
            $url = Storage::url($path);
            $article->images()->create(['url' => $url]);
        }

        return new ArticleResource($article->load('images'));
    }

    /**
     * Actualizar artículo con edición de imágenes (reemplazo, eliminación y agregado).
     */
    /*public function update(Request $request, Article $article)
    {
        $article = Article::with('images')->findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'image' => 'nullable|array',
            'image.*' => 'image|max:50048',
            'image_ids_to_replace' => 'nullable|array',
            'image_ids_to_replace.*' => 'integer|exists:images,id',
            'image_ids_to_delete' => 'nullable|array',
            'image_ids_to_delete.*' => 'integer|exists:images,id',
        ]);

        // LOG de depuración
        Log::info(" UPDATE ARTICLE ID: $id");
        Log::info(" Campos: ", $request->only('name', 'description', 'price'));
        Log::info("A eliminar: " . json_encode($request->input('image_ids_to_delete')));
        Log::info("A reemplazar: " . json_encode($request->input('image_ids_to_replace')));
        Log::info(" Imágenes recibidas: " . count($request->file('image') ?? []));

        // Actualiza campos
        $article->update($request->only(['name', 'description', 'price']));

        // Eliminar imágenes
        if ($request->filled('image_ids_to_delete')) {
            foreach ($request->input('image_ids_to_delete') as $imageId) {
                $image = $article->images()->where('id', $imageId)->first();
                if ($image) {
                    Storage::disk('public')->delete(str_replace('/storage/', '', $image->url));
                    $image->delete();
                }
            }
        }

        // Validar total de imágenes (máximo 10)
        $currentCount = $article->images()->count();
        $deleting = count($request->input('image_ids_to_delete', []));
        $replacing = count($request->input('image_ids_to_replace', []));
        $adding = count($request->file('image') ?? []);
        $finalTotal = $currentCount - $deleting - $replacing + $adding;

        if ($finalTotal > 10) {
            return response()->json([
                'message' => "No se pueden exceder 10 imágenes por artículo. Total después de cambios: $finalTotal"
            ], 422);
        }

        // Reemplazar imágenes
        $handledReplacement = false;
        if ($request->hasFile('image') && $request->filled('image_ids_to_replace')) {
            $newImages = $request->file('image');
            $idsToReplace = $request->input('image_ids_to_replace');
            $handledReplacement = true;

            foreach ($idsToReplace as $index => $imageId) {
                $image = Image::find($imageId);
                if ($image && $image->imageable_id == $article->id && isset($newImages[$index])) {
                    Storage::disk('public')->delete(str_replace('/storage/', '', $image->url));
                    $path = $newImages[$index]->store('imagenes', 'public');
                    $url = Storage::url($path);
                    $image->update(['url' => $url]);
                }
            }
        }

        // Agregar nuevas imágenes (solo si no hubo reemplazo)
        if (!$handledReplacement && $request->hasFile('image')) {
            foreach ($request->file('image') as $img) {
                $path = $img->store('imagenes', 'public');
                $url = Storage::url($path);
                $article->images()->create(['url' => $url]);
            }
        }

        return response()->noContent(); 

    }*/

    public function update(Request $request, Article $article)
    {

        Gate::authorize('update',$article);
        $validated = $request -> validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'image' => 'nullable|array',
            'image.*' => 'image|max:50048',
            'image_ids_to_replace' => 'nullable|array',
            'image_ids_to_replace.*' => 'integer|exists:images,id',
            'image_ids_to_delete' => 'nullable|array',
            'image_ids_to_delete.*' => 'integer|exists:images,id',
        ]);
        
        // Actualiza campos
        $article->update($request->only(['name', 'description', 'price']));

        // Eliminar imágenes
        if ($request->filled('image_ids_to_delete')) {
            foreach ($request->input('image_ids_to_delete') as $imageId) {
                $image = $article->images()->where('id', $imageId)->first();
                if ($image) {
                    Storage::disk('public')->delete(str_replace('/storage/', '', $image->url));
                    $image->delete();
                }
            }
        }

        // Validar total de imágenes (máximo 10)
        $currentCount = $article->images()->count();
        $deleting = count($request->input('image_ids_to_delete', []));
        $replacing = count($request->input('image_ids_to_replace', []));
        $adding = count($request->file('image') ?? []);
        $finalTotal = $currentCount - $deleting - $replacing + $adding;

        if ($finalTotal > 10) {
            return response()->json([
                'message' => "No se pueden exceder 10 imágenes por artículo. Total después de cambios: $finalTotal"
            ], 422);
        }

        // Reemplazar imágenes
        $handledReplacement = false;
        if ($request->hasFile('image') && $request->filled('image_ids_to_replace')) {
            $newImages = $request->file('image');
            $idsToReplace = $request->input('image_ids_to_replace');
            $handledReplacement = true;

            foreach ($idsToReplace as $index => $imageId) {
                $image = Image::find($imageId);
                if ($image && $image->imageable_id == $article->id && isset($newImages[$index])) {
                    Storage::disk('public')->delete(str_replace('/storage/', '', $image->url));
                    $path = $newImages[$index]->store('imagenes', 'public');
                    $url = Storage::url($path);
                    $image->update(['url' => $url]);
                }
            }
        }

        // Agregar nuevas imágenes (solo si no hubo reemplazo)
        if (!$handledReplacement && $request->hasFile('image')) {
            foreach ($request->file('image') as $img) {
                $path = $img->store('imagenes', 'public');
                $url = Storage::url($path);
                $article->images()->create(['url' => $url]);
            }
        }


        return new ArticleResource($article->fresh('images'));
    }

    /**
     * Eliminar artículo.
     */
    /*public function destroy(Article $article): RedirectResponse
    {
        $article = Article::with('images')->findOrFail($id);

        foreach ($article->images as $image) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $image->url));
            $image->delete();
        }

        $article->delete();

        return response()->json(['message' => 'Artículo eliminado correctamente'], 200);
    }*/
    
    public function destroy(Article $article)
    {
        Gate::authorize('delete', $article);
        $article->status = 0; // 0 = no visible, 1 = visible
        $article->save();

        return response()->json(['message' => 'Artículo eliminado correctamente'], 200);

        /*Gate::authorize('delete',$article);
        $article -> delete();
        return redirect()->route('articles.index')
            ->with('success','Articulo eliminado correctamente');*/

    }

}

/*
public function destroy(string $id)
    {
        // Buscar artículo con sus imágenes
        $article = Article::with('images')->findOrFail($id);

        // Copiar los datos antes de eliminar
        $articleData = $article->toArray();

        // Eliminar imágenes físicamente y de la BD
        foreach ($article->images as $image) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $image->url));
            $image->delete();
        }

        // Eliminar el artículo
        $article->delete();

        // Devolver datos eliminados
        return response()->json([
            'message' => 'Artículo eliminado correctamente',
            'deleted_article' => $articleData
        ], 200);
    }
*/