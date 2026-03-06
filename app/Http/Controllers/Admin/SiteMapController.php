<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Sitemap\SitemapGenerator;
use Illuminate\Support\Facades\Route;
use Brian2694\Toastr\Facades\Toastr;
use function App\CPU\translate;
use Illuminate\Support\Facades\Storage;

class SiteMapController extends Controller
{
    public function index()
    {
        return view('admin-views.site-map.view');
    }

    public function download()
    {
        $path = public_path('sitemap.xml');
    
        if (!file_exists($path)) {
            return "Sitemap not generated yet. Please run: php artisan sitemap:generate";
        }
    
        return response()->download($path);
    }
}
