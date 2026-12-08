<?php

namespace App\Http\Controllers;

use App\Models\BusinessWebsite;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicWebsiteController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $website = BusinessWebsite::with('business')
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $page = (string) $request->query('page', 'home');
        if (! in_array($page, ['home', 'about', 'services', 'contact'], true)) {
            $page = 'home';
        }

        $business = $website->business;
        abort_unless($business, 404);

        return view('business-websites.public', compact('website', 'business', 'page'));
    }
}
