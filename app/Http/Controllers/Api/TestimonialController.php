<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Helper;
use App\Helpers\Response as R;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Validator, Auth, DB, Gate, File, Mail, Hash;

class TestimonialController extends Controller
{
    protected $perPage = 20;

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 20; //config('constants.per_page');
    }

    public function List()
    {
        $filters = $this->request->all();
        $list = Testimonial::where('id', '>', 0)
            ->where('status', 'approved');
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        // Limit the number of results to 3
        // $list->take(3);

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
    }

    public function AdminList()
    {
        $filters = $this->request->all();
        $list = Testimonial::where('id', '>', 0);
        if (isset($filters['keyword']) && $filters['keyword'] !== 'null') {
            $list->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $list->orderBy($filters['order_by'], $filters['order']);
        }

        // Limit the number of results to 3
        // $list->take(3);

        return R::Success(__('List'), isset($filters['page']) ? $list->paginate($filters['perPage']) : $list->get());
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

        $faqCategory = Testimonial::find($inputs['id']);

        if (!$faqCategory) {
            return R::SimpleError(__('No Record Found'));
        }

        return R::Success('data', $faqCategory);
    }

    public function Add()
    {
        $inputs = $this->request->except('image');

        $validator = Validator::make($inputs, [
            'description' => 'required',
            'name' => 'required',
            'rating' => 'required',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        $inputs['status'] = 'approved';
        $data = Testimonial::create($inputs);
        if ($this->request->hasFile('image')) {
            $file = $this->request->file('image');
            $result = $file->storeAs('images/testimonials/image', $data->id);
        }

        return R::Success(__('Added successfully'), $data);
    }


    public function AddByUser()
    {
        $inputs = $this->request->except('image');

        $validator = Validator::make($inputs, [
            'description' => 'required',
            //'name' => 'required',
            'rating' => 'required',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        $name = '';
        if (auth()->check()) {
            $name = auth()->user()->firstName . ' ' . auth()->user()->lastName;
            $inputs['name'] = $name;
            $data = Testimonial::create($inputs);
            if ($this->request->hasFile('image')) {
                $file = $this->request->file('image');
                $result = $file->storeAs('images/testimonials/image', $data->id);
            }
            return R::Success(__('Added successfully'), $data);
        } else {
            return R::SimpleError(__("User needs to be logged in for adding testimonial!"));
        }



    }

    public function Update()
    {

        $inputs = $this->request->except('image');
        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $aboutPage = Testimonial::find($inputs['id']);

        if (!$aboutPage) {
            return R::SimpleError(__("No Record Found"));
        }


        $pages_data = [];

        $pages_data["description"] = isset($inputs["description"]) ? $inputs["description"] : $aboutPage->description;
        $pages_data["name"] = isset($inputs["name"]) ? $inputs["name"] : $aboutPage->name;
        $pages_data["rating"] = isset($inputs["rating"]) ? $inputs["rating"] : $aboutPage->rating;

        $aboutPage->update($inputs);

        $data = Testimonial::find($inputs['id']);

        if ($this->request->hasFile('image')) {
            $file = $this->request->file('image');
            $result = $file->storeAs('images/testimonials/image', $data->id);
        }

        return R::Success(__('updated successfully'), $data);
    }

    public function DownloadImage($id)
    {
        $path = storage_path("app/images/testimonials/image/$id");
        if (!File::exists($path)) {
            $path = public_path("images/avatars/no-image.jpg");
        }

        $file = File::get($path);
        $type = File::mimeType($path);
        $response = response()->make($file, 200);
        $response->header("Content-Type", $type);
        return $response;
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
        $infoPage = Testimonial::find($inputs['id']);

        if (!$infoPage) {
            return R::SimpleError(__("No Record Found"));
        }

        $infoPage->delete();

        return R::Success(__('Deleted successfully'));
    }

    public function Approve()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        Testimonial::find($inputs['id'])
            ->update(['status' => 'approved']);

        return R::Success(__('Approved Successfully'));
    }

    public function Reject()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        Testimonial::find($inputs['id'])
            ->update(['status' => 'rejected']);


        return R::Success(__('Rejected Successfully'));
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

        Testimonial::find($inputs['id'])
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

        Testimonial::find($inputs['id'])
            ->update(['status' => 'inactive']);


        return R::Success(__('Deactivated Successfully'));
    }
}
