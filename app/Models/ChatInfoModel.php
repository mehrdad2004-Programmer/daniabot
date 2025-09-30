<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\HistoryModel;

class ChatInfoModel extends Model
{
    protected $table = "chat_info";

    protected $fillable = [
        "username",
        "title",
        "date",
        "time"
    ];

    public function chat_history(){
        return $this->hasMany(HistoryModel::class, "chat_id", "chat_id");
    }

}
