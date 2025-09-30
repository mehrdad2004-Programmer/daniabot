<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlansModel extends Model
{
    protected $table = "plans";

    protected $fillable = [
        "title",
        "generate",
        "ocr",
        "text",
        "price",
        "type"
    ];
}
