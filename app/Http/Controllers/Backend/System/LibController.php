<?php

namespace App\Http\Controllers\Backend\System;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\App;
use App\Traits\Lib\DynamicDataTrait;
use App\Traits\Lib\CustomDataTrait;
use Illuminate\Support\Facades\Auth;

class LibController extends Controller
{
    use DynamicDataTrait, CustomDataTrait;

    /**
     * SYSTEMS DATA RETURN
     */
    public function systems()
    {
        return [
            "global"      => $this->index(),
            "profile"     => Auth::guard('admin')->user()->profile ?? '',
            "permissions" => App::make('premitedMenuArr'),
            "site"        => App::make('siteSettingObj'),
            "menus"       => App::make('sideMenus'),
        ];
    }

    private function index()
    {
        $data = [];
        $data += $this->customData();
        $data += $this->commonCustomData();
        $data += $this->dynamicData();
        $data += $this->commonDynamicData();
        return $data;
    }
}
