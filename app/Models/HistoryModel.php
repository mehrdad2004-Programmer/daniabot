<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ChatInfoModel;

class HistoryModel extends Model
{
    protected $table = "history";

    protected $fillable = [
        "username",
        "msg_id",
        "prompt",
        "prompt_type",
        "response",
        "role",
        "chat_id",
        "type",
        "date",
        "time"
    ];

    public function chat_history(){
        return $this->belongsTo(ChatInfoModel::class, "chat_id", "chat_id");
    }
}
