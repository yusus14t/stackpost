<?php

namespace Modules\AdminThemes\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class ThemeAssetController extends Controller
{
    public function shared(Request $request, string $path)
    {
        return $this->serve(theme_shared_asset_absolute_path($path), $request);
    }

    public function theme(Request $request, string $area, string $theme, string $path)
    {
        return $this->serve(theme_asset_absolute_path($path, $area), $request);
    }

    protected function serve(string $absolutePath, Request $request)
    {
        abort_unless(File::exists($absolutePath) && File::isFile($absolutePath), 404);

        $mimeType = File::mimeType($absolutePath) ?: 'application/octet-stream';
        $lastModified = File::lastModified($absolutePath);
        $etag = md5($absolutePath.'|'.$lastModified.'|'.File::size($absolutePath));

        $response = Response::file($absolutePath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $lastModified).' GMT',
        ]);

        if ($request->headers->get('If-None-Match') === $etag) {
            $response->setNotModified();
        }

        return $response;
    }
}
