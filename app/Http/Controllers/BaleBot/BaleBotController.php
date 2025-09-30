<?php

namespace App\Http\Controllers\BaleBot;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HistoryModel;
use App\Models\ChatInfoModel;
use Exception;
use Illuminate\Support\Facades\Http;


class BaleBotController extends Controller
{
    public static $token = "1724073611:3RT9yNtRbyLS5I1ySu6M96zzB2TgLb2tBiYmhXEK";
    public static $base_url = "https://tapi.bale.ai/bot";
    public static $WEB_HOOK = "https://mandegarhs.ir/ChatBot/api/chatbot/bale/sendMessage";

    public static $AI_TOKEN = "aa-5E9aRVIcUppGPRNRcfjMhjb0lgVzUzWkNG4U9IlARQ6FTSc4";
    public static $AI_URL = "https://api.avalapis.ir/v1/chat/completions";
    


    public function sendMessage(Request $request){
        try{
            $chat_id = $this->get_updates()['chat_id'];
            $message = $this->get_updates()['message'];

            $data = HistoryModel::where("username", $chat_id)->orderBy('id', "desc")->take(4)->get();

            //sending messaage to ai
            $all_data = [
                [
                    "role" => "system",
                    "content" => "you are a helpful assistant."
                ],
                [
                    'role' => "system",
                    "content" => "you are dania chatbot, created in Qom Azad University, AI Colllege"
                ],
            ];  

            //fetching last messages
            foreach($data as $item) {
                array_push($all_data, [
                    "role" => $item['role'],
                    "content" => $item['prompt']
                ]);
            }

            //pushing user prompt to fetched data
            array_push($all_data, [
                "role" => "user",
                "content" => $message
            ]);


            $ai_generated = Http::withHeaders([
                "Content-Type" => "application/json",
                "Authorization" => "Bearer " . self::$AI_TOKEN
            ])->post(self::$AI_URL, [
                "model" => "gpt-4o",
                "messages" => $all_data
            ]);


            HistoryModel::create([
                "username" => $chat_id,
                "role" => "user",
                "prompt" => $message,
                "type" => "bale",
                "date" => "9999",
                "time" => "9999"
            ]);

            HistoryModel::create([
                "username" => $chat_id,
                "role" => "assistant",
                "prompt" => $ai_generated->json()['choices'][0]['message']['content'],
                "type" => "bale",
                "date" => "9999",
                "time" => "9999"
            ]);
            
            $res = Http::withHeaders([
                "Content-Type" => "application/json"
            ])->post(self::$base_url . self::$token . "/sendMessage", [
                "chat_id" => $chat_id,
                "text" => $ai_generated->json()['choices'][0]['message']['content']
            ]);

            return response()->json([
                "data" => $res->json(),
                "statuscode" => 201
            ], 201);

        }catch(Exception $e){
            return response()->json([
                "err" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function get_updates(){
        $res = Http::withHeaders([
            "Content-Type" => "application/json"
        ])->get(self::$base_url . self::$token . "/getUpdates");

        return [
            "data" => $res->json(),
            "chat_id" => end($res->json()['result'])['message']['chat']['id'],
            "message" => end($res->json()['result'])['message']['text'],
            "statuscode" => 200
        ];
    }

    public function setWebHook(){
        $res = Http::withHeaders([
            "Content-Type" => "application/json"
        ])->post(self::$base_url . self::$token . "/setWebhook", [
            "url" => self::$WEB_HOOK
        ]);

        return $res->json();
    }

}
