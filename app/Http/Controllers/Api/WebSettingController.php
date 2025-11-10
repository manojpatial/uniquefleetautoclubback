<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, Gate, File, Mail, Hash;
use Illuminate\Http\Request;
use App\Helpers\Response as R;
use App\Helpers\Helper;

use App\Models\WebSetting;

class WebSettingController extends Controller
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
            'currency' => 'required|string',
            'radius' => $inputs['radius']
                ? 'required|numeric|min:0|max:999999.99'
                : 'nullable',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }


        $data = WebSetting::create($inputs);
        return R::Success('Added Successfully', $data);
    }


    public function Update()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
            'currency' => 'nullable|string',
            'radius' => $inputs['radius']
                ? 'required|numeric|min:0|max:999999.99'
                : 'nullable',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $WebSetting = WebSetting::find($inputs['id']);
        if (!$WebSetting) {
            return R::SimpleError(__('No Record Found'));
        }
        $WebSetting->update($inputs);
        $res_data = WebSetting::find($inputs['id']);
        return  R::Success(__('Updated Successfully'), $res_data);
    }

    public function Detail()
    {

        $WebSetting = WebSetting::first();

        if (!$WebSetting) {
            return R::Success(__('No Record Found'));
        }

        return R::Success('data', $WebSetting);
    }
}
