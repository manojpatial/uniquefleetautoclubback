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
use \Carbon\Carbon;
use \App\Models\ContactUs;

class ContactUsController extends Controller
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
        $list = ContactUs::where('status', 'active');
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
        $list = ContactUs::where('id', '>', 0)
            ->where('userId', null);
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
    public function registeredUserList()
    {
        $filters = $this->request->all();

        $list = ContactUs::whereNotNull('userId')->with('user.State');

        if (!empty($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where('name', 'like', '%' . $filters['keyword'] . '%');
        }

        if (!empty($filters['stateId']) && $filters['stateId'] !== 'null') {
            $list->whereHas('user', function ($query) use ($filters) {
                $query->where('stateId', $filters['stateId']);
            });
        }

        if (
            !empty($filters['order']) && $filters['order'] !== 'null' &&
            !empty($filters['order_by']) && $filters['order_by'] !== 'null'
        ) {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(
            __('List'),
            isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get()
        );
    }


    public function Add()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'name' => 'nullable|string',
            'email' => 'nullable|email',
            'message' => 'required',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        // Check if user is authenticated
        if (auth()->check()) {
            $inputs['userId'] = auth()->user()->id;  // Add userId to inputs if logged in
        }

        $data = ContactUs::create($inputs);
        return R::Success('Added Successfully');
    }


    public function Update()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required',
            'name' => 'nullable|string',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $faqCategory = FaqCategory::find($inputs['id']);
        if (!$faqCategory) {
            return R::SimpleError(__('No Record Found'));
        }
        $faqCategory->update($inputs);
        $res_data = FaqCategory::find($inputs['id']);
        return R::Success(__('Updated Successfully'), $res_data);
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

        $faqCategory = ContactUs::find($inputs['id']);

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
            $faqCategory = ContactUs::find($inputs['id']);
            $faqCategory->delete();
        } catch (\Exception $e) {
            Log::error($e);
            return R::SimpleError(__("Error In Del Record"));
        }


        return R::Success(__('deleted successfully'));
    }
}
