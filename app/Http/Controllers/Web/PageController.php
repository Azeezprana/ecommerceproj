<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Model\BusinessSetting;
use App\Model\HelpTopic;
use Illuminate\Http\Request;
use App\Model\Seo;

class PageController extends Controller
{
    public function helpTopic()
    {
        $helps = HelpTopic::Status()->latest()->get();
        
        $seo = Seo::where('meta_type', 'footer_faq')->first();
        
        $meta_title = $seo->meta_title ?? translate('FAQs');
        $meta_description = $seo->meta_description ?? '';
       
        return view(VIEW_FILE_NAMES['faq'], compact('helps','meta_title','meta_description'));
    }

    public function contacts()
    {
        $recaptcha = \App\CPU\Helpers::get_business_settings('recaptcha');
        
        $seo = Seo::where('meta_type', 'footer_help_support')->first();
        
        $meta_title = $seo->meta_title ?? translate('Help_&_Support');
        $meta_description = $seo->meta_description ?? '';
        
        return view(VIEW_FILE_NAMES['contacts'],compact('recaptcha', 'meta_title', 'meta_description'));
        
    }

    public function about_us()
    {
        $about_us = BusinessSetting::where('type', 'about_us')->first();
        
        $seo = Seo::where('meta_type', 'footer_about_company')->first();
        
        $meta_title = $seo->meta_title ?? translate('About_Us');
        $meta_description = $seo->meta_description ?? '';
        
        return view(VIEW_FILE_NAMES['about_us'], [
            'about_us' => $about_us,
            'meta_title' => $meta_title,
            'meta_description' => $meta_description
        ]);
    }

    public function termsand_condition()
    {
        $seo = Seo::where('meta_type', 'footer_terms_conditions')->first();
        
        $meta_title = $seo->meta_title ?? translate('terms_condition');
        $meta_description = $seo->meta_description ?? '';
        
        $terms_condition = BusinessSetting::where('type', 'terms_condition')->first();
        return view(VIEW_FILE_NAMES['terms_conditions_page'], compact('terms_condition', 'meta_title', 'meta_description'));
    }

    public function privacy_policy()
    {
        
        $seo = Seo::where('meta_type', 'footer_privacy_policy')->first();
        
        $meta_title = $seo->meta_title ?? translate('privacy_policy');
        $meta_description = $seo->meta_description ?? '';
        
        $privacy_policy = BusinessSetting::where('type', 'privacy_policy')->first();
        return view(VIEW_FILE_NAMES['privacy_policy_page'], compact('privacy_policy', 'meta_title', 'meta_description'));
    }

    public function refund_policy()
    {
        
        $seo = Seo::where('meta_type', 'footer_refund_policy')->first();
        
        $meta_title = $seo->meta_title ?? translate('refund_policy');
        $meta_description = $seo->meta_description ?? '';
        
        $refund_policy = json_decode(BusinessSetting::where('type', 'refund-policy')->first()->value);
        if(!$refund_policy->status){
            return back();
        }
        $refund_policy = $refund_policy->content;
        return view(VIEW_FILE_NAMES['refund_policy_page'], compact('refund_policy', 'meta_title', 'meta_description'));
    }

    public function return_policy()
    {
        $seo = Seo::where('meta_type', 'footer_return_policy')->first();
        
        $meta_title = $seo->meta_title ?? translate('return_policy');
        $meta_description = $seo->meta_description ?? '';
        $return_policy = json_decode(BusinessSetting::where('type', 'return-policy')->first()->value);
        if(!$return_policy->status){
            return back();
        }
        $return_policy = $return_policy->content;
        return view(VIEW_FILE_NAMES['return_policy_page'], compact('return_policy', 'meta_title', 'meta_description'));
    }

    public function cancellation_policy()
    {
        $seo = Seo::where('meta_type', 'footer_cancelation_policy')->first();
        
        $meta_title = $seo->meta_title ?? translate('cancellation_policy');
        $meta_description = $seo->meta_description ?? '';
        $cancellation_policy = json_decode(BusinessSetting::where('type', 'cancellation-policy')->first()->value);
        if(!$cancellation_policy->status){
            return back();
        }
        $cancellation_policy = $cancellation_policy->content;
        return view(VIEW_FILE_NAMES['cancellation_policy_page'], compact('cancellation_policy', 'meta_title', 'meta_description'));
    }
}
