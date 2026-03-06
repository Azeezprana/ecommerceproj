<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Response;
use App\Model\Product;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = [
            [
                'loc' => URL::to('/'),
                'lastmod' => now()->toDateString(),
            ],
            [
                'loc' => URL::to('/about-us'),
                'lastmod' => now()->toDateString(),
            ],
            [
                'loc' => URL::to('/contacts'),
                'lastmod' => now()->toDateString(),
            ],
        ];

        // -------------------------------
        // DYNAMIC PRODUCTS ADDED
        // -------------------------------
        $products = Product::where('status', 1)->get();

        foreach ($products as $product) {
            $urls[] = [
                'loc' => URL::to('/product/' . $product->slug), // adjust if different
                'lastmod' => $product->updated_at->toDateString(),
            ];
        }

        // -------------------------------

        $content = view('sitemap', compact('urls'))->render();

        return Response::make($content, 200)
            ->header('Content-Type', 'application/xml');
    }
}
