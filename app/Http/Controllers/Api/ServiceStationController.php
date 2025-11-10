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
use App\Models\ServiceStation;


class ServiceStationController extends Controller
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
        $list = ServiceStation::where('status', 'active');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%' . $filters['keyword'] . '%');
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
        $list = ServiceStation::where('id', '>', 0);
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }


    public function Add()
    {
        $inputs = $this->request->except('logo');
        $v = Validator::make($inputs, [
            'title' => 'required|string',
            // 'phone' => 'required|string',
            // 'address' => 'required|string',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $data = ServiceStation::create($inputs);
        if ($this->request->hasFile('logo')) {
            $file = $this->request->file('logo');
            $result = $file->storeAs('images/service-stations/logo', $data->id);
        }
        return R::Success('Added Successfully', $data);
    }


    public function Update()
    {
        $inputs = $this->request->except('logo');
        $v = Validator::make($inputs, [
            'id' => 'required',
            'title' => 'nullable|string',
            // 'phone' => 'nullable|string',
            // 'address' => 'nullable|string',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $serviceStation = ServiceStation::find($inputs['id']);
        if (!$serviceStation) {
            return R::SimpleError(__('No Record Found'));
        }
        $serviceStation->update($inputs);

        if ($this->request->hasFile('logo')) {
            $file = $this->request->file('logo');
            $result = $file->storeAs('images/service-stations/logo', $serviceStation->id);
        }

        $res_data = ServiceStation::find($inputs['id']);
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

        $faqCategory = ServiceStation::find($inputs['id']);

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
            $faqCategory = ServiceStation::find($inputs['id']);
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
            'id' => 'required|integer',
        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $faqCategory = ServiceStation::find($inputs['id']);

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
            'id' => 'required|integer',

        ]);
        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $faqCategory = ServiceStation::find($inputs['id']);

        if (!$faqCategory) {
            return R::SimpleError(__('No Record Found'));
        }

        $faqCategory->update(['status' => 'Inactive']);

        return R::Success(__('Deactivated successfully'));
    }

    public function DownloadImage($id)
    {
        $path = storage_path("app/images/service-stations/logo/$id");
        if (!File::exists($path)) {
            $path = public_path("images/avatars/no-image.jpg");
        }

        $file = File::get($path);
        $type = File::mimeType($path);
        $response = response()->make($file, 200);
        $response->header("Content-Type", $type);
        return $response;
    }
}
