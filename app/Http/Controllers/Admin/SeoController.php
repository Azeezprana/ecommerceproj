<?php

namespace App\Http\Controllers\Admin;

use App\Model\Seo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Brian2694\Toastr\Facades\Toastr;

class SeoController extends Controller
{
    // Show the form with both cards
    public function create()
    {
        // Fetch meta records for display (optional)
        $find_what_you_need = Seo::where('meta_type', 'find_what_you_need')->first();
        $your_choice        = Seo::where('meta_type', 'your_choice')->first();

        return view('admin-views.seo.create', compact('find_what_you_need', 'your_choice'));
    }

    // Store or Update Find What You Need Meta
    public function find_what_you_need_store(Request $request)
    {
        $request->validate([
            'fwyn_meta_type'        => 'required|string|max:255',
            'fwyn_meta_title'       => 'required|string|max:255',
            'fwyn_meta_description' => 'nullable|string',
        ]);

        Seo::updateOrInsert(
            ['meta_type' => $request->fwyn_meta_type],   // condition
            [
                'meta_title'       => $request->fwyn_meta_title,
                'meta_description' => $request->fwyn_meta_description,
            ]
        );

        Toastr::success('Find What You Need SEO Meta saved successfully');
        return back();
    }
    
    
    
    public function footer()
    {
        // Define all footer items you want to save
        $footerItems = $this->footerItems();

        $types = array_keys($footerItems);

        $seoRows = Seo::whereIn('meta_type', $types)->get()->keyBy('meta_type');

        return view('admin-views.seo.footer', [
            'footerItems' => $footerItems,
            'seoRows' => $seoRows,
        ]);
    }

    public function saveFooter(Request $request)
    {
        $footerItems = $this->footerItems();

        // Validate each footer item inputs
        $rules = [];
        $messages = [];

        foreach ($footerItems as $metaType => $label) {
            $rules["meta_title.$metaType"] = ['required', 'string', 'max:60'];
            $rules["meta_description.$metaType"] = ['required', 'string', 'max:350'];

            $messages["meta_title.$metaType.max"] = "$label: Meta Title must be 50–60 characters.";
            $messages["meta_description.$metaType.max"] = "$label: Meta Description max is 350 characters.";
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($v) use ($request, $footerItems) {
            // Duplicate meta title check across all SEO rows
            $allTitles = collect($request->input('meta_title', []));

            // Duplicate within the same form submission
            $duplicates = $allTitles->filter()->duplicates();
            if ($duplicates->count() > 0) {
                $v->errors()->add('meta_title', 'Duplicate Meta Titles found in Footer items. Please make each unique.');
            }

            // Duplicate vs DB
            foreach ($footerItems as $metaType => $label) {
                $title = $request->input("meta_title.$metaType");
                if (!$title) continue;

                $exists = Seo::where('meta_title', $title)
                    ->where('meta_type', '!=', $metaType)
                    ->exists();

                if ($exists) {
                    $v->errors()->add("meta_title.$metaType", "$label: Meta Title already exists for another page. Avoid duplicates.");
                }

                if ($this->isKeywordStuffing($title)) {
                    $v->errors()->add("meta_title.$metaType", "$label: Meta Title looks like keyword stuffing. Make it natural.");
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Save all footer meta rows
        foreach ($footerItems as $metaType => $label) {
            Seo::updateOrCreate(
                ['meta_type' => $metaType],
                [
                    'meta_title' => $request->input("meta_title.$metaType"),
                    'meta_description' => $request->input("meta_description.$metaType"),
                ]
            );
        }
        
        Toastr::success('Footer SEO meta saved successfully');
        return back();
    }

    // --------------------------
    // Helpers
    // --------------------------

    private function footerItems(): array
    {
        // ✅ Prefix is footer_
        return [
            'footer_about_company'      => 'About Company',
            'footer_privacy_policy'     => 'Privacy Policy',
            'footer_terms_conditions'   => 'Terms & Conditions',
            'footer_refund_policy'      => 'Refund Policy',
            'footer_return_policy'      => 'Return Policy',
            'footer_cancelation_policy' => 'Cancelation Policy',
            'footer_support_ticket'     => 'Support Ticket',

            // If you also want Quick Links or Accounts, add them here:
            'footer_featured_products'  => 'Featured Products',
            'footer_top_stores'         => 'Top Stores',
            'footer_latest_products'    => 'Latest Products',
            'footer_faq'                => 'FAQ',
            'footer_profile'            => 'Profile',
            'footer_track_order'        => 'Track Order',
            'footer_help_support'       => 'Help & Support',
        ];
    }

    private function isKeywordStuffing(string $text): bool
    {
        $words = collect(preg_split('/\s+/', Str::lower(trim($text))))
            ->filter(fn($w) => strlen($w) > 2);

        if ($words->count() === 0) return false;

        $counts = $words->countBy();
        $maxRepeat = $counts->max();

        // If any word repeats 4+ times in title => suspicious
        return $maxRepeat >= 4;
    }

    // Store or Update Your Choice Meta
    // public function your_choice_store(Request $request)
    // {
    //     $request->validate([
    //         'your_choice_meta_type'        => 'required|string|max:255',
    //         'your_choice_meta_title'       => 'required|string|max:255',
    //         'your_choice_meta_description' => 'nullable|string',
    //     ]);

    //     Seo::updateOrInsert(
    //         ['meta_type' => $request->your_choice_meta_type],   // condition
    //         [
    //             'meta_title'       => $request->your_choice_meta_title,
    //             'meta_description' => $request->your_choice_meta_description,
    //         ]
    //     );

    //     return back()->with('success', 'Your Choice SEO Meta saved successfully');
    // }
}
