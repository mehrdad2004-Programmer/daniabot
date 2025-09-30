<?php

namespace App\Http\Controllers\ZarinPalController;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\PaymentHistoryModel;
use App\Models\PlansModel;
use App\Models\ActivePlansModel;

require_once __DIR__ . "/../jdf/jdf.php";

class ZarinPalController extends Controller
{
    public static $SANDBOX_BASEURL = "https://sandbox.zarinpal.com";
    public static $MAIN_BASEURL = "https://payment.zarinpal.com";
    public static $CALLBACK_URL = "https://daniabot.ir/bill";

    public static $MARCHANT_ID = "42adee1e-4fad-4569-bc18-6418bca98a87";

    public function pay(Request $request){
        try{
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ])->post(self::$MAIN_BASEURL . '/pg/v4/payment/request.json', [
                'merchant_id' => self::$MARCHANT_ID,  // Fixed typo here
                'amount' => $request->amount,
                'callback_url' => self::$CALLBACK_URL,
                'description' => $request->description,
            ]);

            if($response->status() == 200){
                $inserted = PaymentHistoryModel::create([
                    "username" => $request->username,
                    "amount" => $request->amount,
                    "authority" => $response->json()['data']['authority'],
                    "product" => $request->product,
                    "date" => jdate("Y/m/d"),
                    "time" => jdate("H:i:s")
                ]);

                if(!$inserted){
                    return response()->json([
                        "msg" => "not inserted",
                        "statuscode" => 400
                    ], 400);
                }

                return redirect(self::$MAIN_BASEURL . "/pg/StartPay/" . $response->json()['data']['authority']);
            }

            return response()->json([
                "data" => $response->json(),
                "statuscode" => $response->status()
            ], $response->status());

        }catch(\Exception $e){
            return response()->json([
                "err" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function check_payment(Request $request){
        try{
            $data = PaymentHistoryModel::where("authority", $request->Authority)->first();

            if(!$data){
                return response()->json([
                    "msg" => "not found",
                    "statuscode" => 404
                ], 404);
            }

            $response = Http::withHeaders([
                "Content-Type" => "application/json",
                "Accept" => "application/json"
            ])->post(self::$MAIN_BASEURL . "/pg/v4/payment/verify.json", [
                "merchant_id" => self::$MARCHANT_ID,
                "authority" => $request->Authority,
                "amount" => (integer)$data->amount
            ]);

            if($response->json()['data']['code'] == 100){
                PaymentHistoryModel::where("authority", $request->Authority)->update([
                    "ref_id" => $response->json()["data"]['ref_id'],
                    "status" => "OK"
                ]);

                $this->sail_plans($data->username, $data->product);
            }
            $res = $response->json();
            $res['data']['date'] = $data->date;
            $res['data']['time'] = $data->time;
            $res['data']['amount'] = $data->amount;
            $res['data']['product'] = $data->product;

            return $res;

        }catch(\Exception $e){
            return response()->json([
                "err" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function getHistory(Request $request){
        try{

            $data = PaymentHistoryModel::where("username", $request->username)->get();

            if($data->isEmpty()){
                return response()->json([
                    "msg" => "not found",
                    "statuscode" => 404
                ], 404);
            }

            return response()->json([
                "data" => $data,
                "statuscode" => 200
            ], 200);

        }catch(\Exception $e){
            return resonse()->json([
                "err" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }


    public function sail_plans($username, $id){
        $plans = PlansModel::where("title", $id)->first();

        $lastPlan = ActivePlansModel::where("username", $username)->orderBy("id", "desc")->first();

        if($lastPlan && (($lastPlan->type == "bundle" && $plans->type == "single") || ($lastPlan->type == "single" && $plans->type == "bundle"))){
            ActivePlansModel::create([
                "username" => $username,
                "generate" => (integer)$lastPlan->generate + (integer)$plans->generate,
                "ocr" => (integer)$lastPlan->ocr + (integer)$plans->ocr,
                "text" => (integer)$lastPlan->text + (integer)$plans->text,
                "type" => $plans->type,
                "title" => $plans->title
            ]);
        }else{
            ActivePlansModel::create([
                "username" => $username,
                "generate" => $plans->generate,
                "ocr" => $plans->ocr,
                "text" => $plans->text,
                "type" => $plans->type,
                "title" => $plans->title
            ]);
        }
        

    }
}
