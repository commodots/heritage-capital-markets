<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SiteSettingController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::query()->pluck('value', 'key')->all();
        if (! array_key_exists('whatsapp_business_phone', $settings)) {
            $settings['whatsapp_business_phone'] = config('services.whatsapp.business_phone', '');
        }

        return Inertia::render('Admin/Settings/Index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $data=$request->validate([
            'company_name'=>['nullable','string','max:255'],
            'phone'=>['nullable','string','max:100'],
            'email'=>['nullable','email','max:255'],
            'address'=>['nullable','string','max:1000'],
            'address_aba'=>['nullable','string','max:1000'],
            'facebook'=>['nullable','string','max:500'],
            'linkedin'=>['nullable','string','max:500'],
            'instagram'=>['nullable','string','max:500'],
            'footer_text'=>['nullable','string','max:1000'],
            'whatsapp_business_phone'=>['nullable','string','max:32'],
        ]);

        foreach ($data as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        return back()->with('success','Site settings updated successfully.');
    }
}
