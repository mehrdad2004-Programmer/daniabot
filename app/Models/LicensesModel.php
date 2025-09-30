<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicensesModel extends Model
{
    protected $table = "licenses";

    protected $fillable = [
        "username",
        "license",
        "text_no",
        "image_no",
        "ocr_no",
        "expire_at",
        "price",
        "status",
        "date",
        "time"
    ];
}
