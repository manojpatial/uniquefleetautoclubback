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


class StateController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 10;
    }


    public function PublicList()
    {
        $filters = $this->request->all();
        $list = State::where('status', 'active');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }


    public function List()
    {
        $filters = $this->request->all();
        $list = State::where('id', '>', 0);
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }


    public function Add()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'name' => 'required|string',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $data = State::create($inputs);
        
        return R::Success('Added Successfully', $data);
    }


    public function Update()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
            'name' => 'nullable|string'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $state = State::find($inputs['id']);
        if (!$state) {
            return R::SimpleError(__('No Record Found'));
        }
        $state->update($inputs);

        $res_data = State::find($inputs['id']);
        return  R::Success(__('Updated Successfully'), $res_data);
    }

    public function Detail()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $faqCategory = State::find($inputs['id']);

        if (!$faqCategory) {
            return R::SimpleError(__('No Record Found'));
        }

        return R::Success('data', $faqCategory);
    }

    public function Delete()
    {

        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        try {
            $faqCategory = State::find($inputs['id']);
            $faqCategory->delete();
        } catch (\Exception $e) {
            Log::error($e);
            return R::SimpleError(__("Error In Del Record"));
        }


        return R::Success(__('deleted successfully'));
    }

    public function Activate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id'    =>  'required|integer',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $faqCategory = State::find($inputs['id']);

        if (!$faqCategory) {
            return R::SimpleError(__('No Record Found'));
        }

        $faqCategory->update(['status' => 'Active']);

        return R::Success(__('Activated successfully'));
    }

    public function Deactivate()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id'    =>  'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $faqCategory = State::find($inputs['id']);

        if (!$faqCategory) {
            return R::SimpleError(__('No Record Found'));
        }

        $faqCategory->update(['status' => 'Inactive']);

        return R::Success(__('Deactivated successfully'));
    }

}
