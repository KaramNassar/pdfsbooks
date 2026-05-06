<?php

namespace App\Http\Controllers;

use App\Models\Adsxyz;

class AdsController extends Controller
{
    public function index()
    {
        $ads = Adsxyz::all();
        return view('admin.ads.index', [
            'ads' => $ads,
        ]);
    }

    public function edit($id)
    {
        return view('admin.ads.edit', [
            'ad' => Adsxyz::find($id)
        ]);
    }

    public function update($id)
    {
        $ad = Adsxyz::find($id);
        if ($ad->update([
            'code' => request('code'),
            'description' => request('description')
        ])){
            return back()->with('success', 'Ad has been updated');
        }

        return back()->with('failed', 'Something wrong happened');

    }

}
