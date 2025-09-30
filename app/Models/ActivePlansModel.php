<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivePlansModel extends Model
{
    protected $table = "active_plans";

    protected $fillable = [
        "username",
        "generate",
        "ocr",
        "text",
        "type",
        "title",
        "status",
        "exp_date",
        "exp_time"
    ];

}
