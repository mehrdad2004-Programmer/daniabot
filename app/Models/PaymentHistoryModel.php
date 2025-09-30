<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentHistoryModel extends Model
{
    protected $table = "payment_history";

    protected $fillable = [
        "username",
        "amount",
        "authority",
        "product",
        "ref_id",
        "status",
        "date",
        "time"
    ];

    public function payment_history(){
        return $this->belongsTo(User::class, "phone_no", "username");
    }

}
