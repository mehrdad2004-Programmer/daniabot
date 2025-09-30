<?php

namespace App\Http\Controllers\OTP;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\OTPModel;
use Illuminate\Support\Facades\Http;

class OTPController extends Controller
{
    public function sendMessage(Request $request){
        try{
            $code = rand(10000, 99999);

            OTPModel::create([
                "phone_no" => $request->phone_no,
                "code" => $code
            ]);

            $baseUrl = 'https://api.ghasedak.me/v2/verification/send/simple';
            $apiKey = '50d9f9b32b623f8381d550e74edc2553ff4731813ba2a83af4a53a9928f119f4';

            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'cache-control' => 'no-cache',
                'content-type' => 'application/x-www-form-urlencoded',
            ])
            ->asForm()
            ->post($baseUrl, [
                'receptor' => $request->phone_no,
                'template' => "asawebinar",
                'type' => "1",
                "param1" => $code
            ]);

            return response()->json([
                "msg" => "inserted",
                "sms_statau" => $response,
                "statuscode" => 201
            ], 201);

        }catch(\Exception $e){
            return response()->json([
                "err" => $e->getMessage() . " at line " . $e->getMessage(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function checkOTP(Request $request){
        try{
            $data = OTPModel::where("phone_no", $request->phone_no)
                ->where("code", $request->code);

            if(!$data->first()){
                return response()->json([
                    "msg" => "not found",
                    "statuscode" => 404
                ], 404);
            }

            $data->delete();

            return response()->json([
                "msg" => "ok",
                "statuscode" => 200
            ], 200);
        }catch(\Exception $e){
            return response()->json([
                "err" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }
}
