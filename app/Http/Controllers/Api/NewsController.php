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
use App\Models\News;


class NewsController extends Controller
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
        $list = News::where('status', 'active');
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
        $list = News::where('id', '>', 0);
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
        $inputs = $this->request->except('logo');
        $v = Validator::make($inputs, [
            'title' => 'required|string',
            'description' => 'required|string',
            'pinned' => 'nullable'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        // Check if the pinned value is 1 in the incoming request
        if (isset($inputs['pinned']) && $inputs['pinned'] == 1) {
            // Update any existing news item with pinned value 1 to 0
            News::where('pinned', 1)->update(['pinned' => 0]);
        }

        $data = News::create($inputs);
        if ($this->request->hasFile('logo')) {
            $file = $this->request->file('logo');
            $result = $file->storeAs('images/news/logo', $data->id);
        }
        return R::Success('Added Successfully', $data);
    }


    public function Update()
    {
        $inputs = $this->request->except('logo');
        $v = Validator::make($inputs, [
            'id' => 'required',
            'title' => 'nullable|string',
            'description' => 'nullable|string',
            'pinned' => 'nullable'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        // Check if the pinned value is 1 in the incoming request
        if (isset($inputs['pinned']) && $inputs['pinned'] == 1) {
            // Update any existing news item with pinned value 1 to 0
            News::where('pinned', 1)->update(['pinned' => 0]);
        }

        $news = News::find($inputs['id']);
        if (!$news) {
            return R::SimpleError(__('No Record Found'));
        }
        $news->update($inputs);

        if ($this->request->hasFile('logo')) {
            $file = $this->request->file('logo');
            $result = $file->storeAs('images/news/logo', $news->id);
        }

        $res_data = News::find($inputs['id']);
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

        $news = News::find($inputs['id']);

        if (!$news) {
            return R::SimpleError(__('No Record Found'));
        }

        return R::Success('data', $news);
    }

    public function PinnedNews()
    {
        $news = News::where('pinned', 1)->first();

        if (!$news) {
            return R::SimpleError(__('No Record Found'));
        }

        return R::Success('data', $news);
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
            $news = News::find($inputs['id']);
            $news->delete();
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

        $news = News::find($inputs['id']);

        if (!$news) {
            return R::SimpleError(__('No Record Found'));
        }

        $news->update(['status' => 'Active']);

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

        $news = News::find($inputs['id']);

        if (!$news) {
            return R::SimpleError(__('No Record Found'));
        }

        $news->update(['status' => 'Inactive']);

        return R::Success(__('Deactivated successfully'));
    }

    public function DownloadImage($id)
    {
        $path = storage_path("app/images/news/logo/$id");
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
