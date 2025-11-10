<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Helper;
use App\Helpers\Response as R;
use App\Http\Controllers\Controller;

use App\Models\InformationalPage;

use Illuminate\Http\Request;
use Validator, Auth, DB, Gate, File, Mail, Hash;

class InformationalPageController extends Controller
{
    protected $perPage = 20;

    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = 20; //config('constants.per_page');
    }

    // public list
    public function PublicList()
    {
        $filters = $this->request->all();
        $query = InformationalPage::where('status', 'active');

        // Apply filters
        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            // for excat match
            $query->where('pageName', $filters['keyword']);
        }

        return R::Success(__('list'), isset($filters['page']) ? $query->paginate($filters['per_page']) : $query->get());
    }

    public function List()
    {
        $filters = $this->request->all();
        $query = InformationalPage::where('id', '>', 0);

        // Apply filters
        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            // $query->where('pageName', 'like', '%' . $filters['keyword'] . '%');
            // for excat match
            $query->where('pageName', $filters['keyword']);
        }

        if (isset($filters['status']) && $filters['status'] != null) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $query->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success(__('list'), isset($filters['page']) ? $query->paginate($filters['per_page']) : $query->get());
    }

    public function Detail()
    {
        $inputs = $this->request->all();

        $validator = Validator::make($inputs, [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }

        $data = InformationalPage::find($inputs['id']);

        return R::Success('data', $data);
    }

    public function Add()
    {
        // $inputs = $this->request->all();
        $inputs = $this->request->except('image');
        $validator = Validator::make($inputs, [
            'pageName' => 'required|string',
            'content' => 'required',
            // 'status' => 'in:active,inactive|nullable',
        ]);

        if ($validator->fails()) {
            return R::ValidationError($validator->errors());
        }
        $data = InformationalPage::create($inputs);

        // if ($this->request->hasFile('image')) {
        //     $file = $this->request->file('image');

        //     // Generate a unique file name
        //     // $uniqueFileName = uniqid() . '.' . $file->getClientOriginalExtension();

        //     // Store the image in the 'images/blog-post-images' directory
        //     $file->storeAs('images/blog-post-images/', $data->id);

        //     // Set the 'cover_image' attribute in the Magazine model
        //     // $inputs['image'] = 'images/blog-post-images/' . $uniqueFileName;
        // }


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

        $infoPages = InformationalPage::find($inputs['id']);

        if (!$infoPages) {
            return R::SimpleError(__("No Record Found"));
        }


        $pages_data = [];

        $pages_data["pageName"] = isset($inputs["pageName"]) ? $inputs["pageName"] : $infoPages->pageName;
        $pages_data["content"] = isset($inputs["content"]) ? $inputs["content"] : $infoPages->content;
       
        // Check if a new cover image is provided
        // if ($this->request->hasFile('image')) {
        //     $file = $this->request->file('image');

        //     // Delete the previous image from storage

        //     $prepath = storage_path("app/images/blog-post-images/'" . $blogsPosts->id);

        //     if (File::exists($prepath)) {

        //         File::delete($prepath);
        //     }

        //     // Generate a unique file name
        //     // $uniqueFileName = uniqid() . '.' . $file->getClientOriginalExtension();

        //     // Store the image in the 'images/blog-images' directory
        //     $file->storeAs('images/blog-post-images/', $blogsPosts->id);

        //     // $posts_data['image'] = 'images/blog-post-images/' . $uniqueFileName;
        // }

        $infoPages->update($inputs);

        $data = InformationalPage::find($inputs['id']);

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
        $infoPage = InformationalPage::find($inputs['id']);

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

        InformationalPage::find($inputs['id'])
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

        InformationalPage::find($inputs['id'])
            ->update(['status' => 'inactive']);


        return R::Success(__('Deactivated Successfully'));
    }
}
