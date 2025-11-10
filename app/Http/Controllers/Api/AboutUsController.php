<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Helper;
use App\Helpers\Response as R;
use App\Http\Controllers\Controller;


use App\Models\AboutUs;
use Illuminate\Http\Request;
use Validator, Auth, DB, Gate, File, Mail, Hash;

class AboutUsController extends Controller
{
    protected $perPage = 20;

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 20; //config('constants.per_page');
    }

    public function Detail()
    {
        $inputs = $this->request->all();

        // $validator = Validator::make($inputs, [
        //     'id' => 'required|integer',
        // ]);

        // if ($validator->fails()) {
        //     return R::ValidationError($validator->errors());
        // }

        $data = AboutUs::first();

        if (!$data) {
            return R::SimpleError(__("No Record Found"));
        }

        return R::Success('data', $data);
    }

    public function Add()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'content' => 'required',
            'headingOne' => 'required',
            'headingTwo' => 'required',
            'headingThree' => 'required',
            'headingFour' => 'required',
            'descriptionOne' => 'required',
            'descriptionTwo' => 'required',
            'descriptionThree' => 'required',
            'descriptionFour' => 'required',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        $data = AboutUs::create($inputs);

        return R::Success(__('Added successfully'), $data);
    }

    public function Update()
    {
        $inputs = $this->request->all();
        // $inputs = $this->request->except('image');
        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $aboutPage = AboutUs::find($inputs['id']);

        if (!$aboutPage) {
            return R::SimpleError(__("No Record Found"));
        }


        $pages_data = [];

        $pages_data["content"] = isset($inputs["content"]) ? $inputs["content"] : $aboutPage->content;
        $pages_data["headingOne"] = isset($inputs["headingOne"]) ? $inputs["headingOne"] : $aboutPage->headingOne;
        $pages_data["headingTwo"] = isset($inputs["headingTwo"]) ? $inputs["headingTwo"] : $aboutPage->headingTwo;
        $pages_data["headingThree"] = isset($inputs["headingThree"]) ? $inputs["headingThree"] : $aboutPage->headingThree;
        $pages_data["headingFour"] = isset($inputs["headingFour"]) ? $inputs["headingFour"] : $aboutPage->headingFour;
        $pages_data["descriptionOne"] = isset($inputs["descriptionOne"]) ? $inputs["descriptionOne"] : $aboutPage->descriptionOne;
        $pages_data["descriptionTwo"] = isset($inputs["descriptionTwo"]) ? $inputs["descriptionTwo"] : $aboutPage->descriptionTwo;
        $pages_data["descriptionThree"] = isset($inputs["descriptionThree"]) ? $inputs["descriptionThree"] : $aboutPage->descriptionThree;
        $pages_data["descriptionFour"] = isset($inputs["descriptionFour"]) ? $inputs["descriptionFour"] : $aboutPage->descriptionFour;


        $aboutPage->update($inputs);

        $data = AboutUs::find($inputs['id']);

        return R::Success(__('updated successfully'), $data);
    }



    public function Delete()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        $infoPage = AboutUs::find($inputs['id']);

        if (!$infoPage) {
            return R::SimpleError(__("No Record Found"));
        }

        $infoPage->delete();

        return R::Success(__('Deleted successfully'));
    }

    public function Activate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        AboutUs::find($inputs['id'])
            ->update(['status' => 'active']);

        return R::Success(__('Activated Successfully'));
    }

    public function Deactivate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        AboutUs::find($inputs['id'])
            ->update(['status' => 'inactive']);


        return R::Success(__('Deactivated Successfully'));
    }
}
