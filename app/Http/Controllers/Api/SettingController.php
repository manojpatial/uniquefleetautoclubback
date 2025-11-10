<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, Gate, File, Mail, Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;
use App\Models\State;
use App\Models\Setting;


class SettingController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
    }

    public function Add()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'minWithdrawalLimit' => 'required|integer',
            'totalCarDiscountAge'  => 'required|integer',
            'totalCarDiscountPercentage'  => 'nullable',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $data = Setting::create($inputs);
        
        return R::Success('Added Successfully', $data);
    }


    public function Update()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
            'minWithdrawalLimit' => 'required|integer',
            'totalCarDiscountAge'  => 'required|integer',
            'totalCarDiscountPercentage'  => 'nullable',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $setting = Setting::find($inputs['id']);
        if (!$setting) {
            return R::SimpleError(__('No Record Found'));
        }
        $setting->update($inputs);

        $res_data = State::find($inputs['id']);
        return  R::Success(__('Updated Successfully'), $res_data);
    }

    public function Detail()
    {
        $setting = Setting::first();

        if (!$setting) {
            return R::SimpleError(__('No Record Found'));
        }

        return R::Success('data', $setting);
    }

}
