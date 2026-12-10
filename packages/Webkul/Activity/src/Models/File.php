<?php

namespace Webkul\Activity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Webkul\Activity\Contracts\File as FileContract;

class File extends Model implements FileContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'activity_files';

    /**
     * The attributes that should be appended to the model.
     *
     * @var array
     */
    protected $appends = ['url'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'path',
        'activity_id',
    ];

    /**
     * Get image url for the product image.
     *
     * Activity files stored on private storage (such as S3 / Garage) are served
     * through the authenticated download route to generate on-demand pre-signed URLs.
     */
    public function url()
    {
        if (! empty($this->id) && Route::has('admin.activities.file_download')) {
            return route('admin.activities.file_download', $this->id);
        }

        return Storage::url($this->path);
    }

    /**
     * Get image url for the product image.
     */
    public function getUrlAttribute()
    {
        return $this->url();
    }

    /**
     * Get the activity that owns the file.
     */
    public function activity()
    {
        return $this->belongsTo(ActivityProxy::modelClass());
    }

    /**
     * @return array
     */
    public function toArray()
    {
        $array = parent::toArray();

        $array['url'] = $this->url;

        return $array;
    }
}
