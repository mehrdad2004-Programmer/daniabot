<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentsModel extends Model
{
    protected $table = "payments";

    protected $fillable = [
        "username",
        "amount",
        "type",
        "RRN",
        "token",
        "status",
        "license",
        "date",
        "time"
    ];
}
