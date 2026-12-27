<?php

namespace App\Http\Controllers;

class FotoController extends Controller
{
    /**
     * Menyajikan foto karya. Dipakai karena hosting gratis tidak mendukung symlink
     * `public/storage`, sehingga foto unggahan baru (di storage/app/public) tidak terjangkau web.
     */
    public function __invoke(string $path)
    {
        abort_if(str_contains($path, '..') || str_starts_with($path, '/'), 404);
        abort_unless(preg_match('/\.(jpe?g|png|webp|gif)$/i', $path), 404);

        foreach ([storage_path('app/public/'.$path), public_path('storage/'.$path)] as $file) {
            if (is_file($file)) {
                return response()->file($file, ['Cache-Control' => 'public, max-age=86400']);
            }
        }

        abort(404);
    }
}
