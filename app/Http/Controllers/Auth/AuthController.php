<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivePlansModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

class AuthController extends Controller
{
    public function register(Request $request){
        try{
            $data = [
                "fullname" => $request->fullname,
                "phone_no" => $request->phone_no,
                "university" => $request->university,
                "field" => $request->field,
                "password" => $request->password
            ];

            //for activating basic plan
            $active = [
                "username" => $request->phone_no,
                "text" => 5,
                "generate" => 1,
                "ocr" => 1,
                "type" => "free_plan"
            ];

            //validation
            $validated = Validator::make($request->all(), [
                "fullname" => "string",
                "phone_no" => "required|string|min:11|max:11",
                "university" => "string",
                "password" => "required|string"
            ]);

            if($validated->fails()){
                return response()->json([
                    "msg" => $validated->errors(),
                    "statuscode" => 422
                ], 422);
            }
            $data['password'] = Hash::make($data['password']);
            
            DB::beginTransaction();
            User::create($data);
            ActivePlansModel::create($active);
            DB::commit();

            return response()->json([
                "msg" => "inserted",
                "statuscode" => 201
            ], 201);
        }catch(\Exception $e){
            DB::rollBack();
            return response()->json([
                "error" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function login(Request $request){
        try{
            $data = [
                "username" => $request->username, //must be their phone_no in the current system
                "password" => $request->password
            ];

            //Validations
            $validated = Validator::make($data, [
                "username" => "required|string|max:11|min:11",
                "password" => "required|string"
            ]);

            if($validated->fails()){
                return response()->json([
                    "msg" => $validated->errors(),
                    "statuscode" => 422
                ], 422);
            }

            $user = User::where("phone_no", $data['username'])->first();

            if(!$user){
                return response()->json([
                    "msg" => "user not found",
                    "statuscode" => 404
                ], 404);
            }

            if(Hash::check($data['password'], $user->password)){
                $token = $user->createToken('auth_token')->plainTextToken;
                return response()->json([
                    "msg" => "loged in",
                    "data" => $user,
                    "token" => $token,
                    "statuscode" => 200
                ], 200);
            }

            return response()->json([
                "msg" => "username or password is incorrect",
                "statuscode" => 400
            ], 400);
        }catch (\Exception $e){
            return response()->json([
                "error" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function updateUser(Request $request){
        try{
            $data = [
                "fullname" => $request->fullname,
                "university" => $request->university,
                "field" => $request->field,
            ];

            $updated = User::where("username", $request->username)->update($data);

            if(!$updated){
                return response()->json([
                    "msg" => "not updated",
                    "statuscode" => 400
                ], 400);
            }

            return response()->json([
                "msg" => "updated",
                "statuscode" => 200
            ], 200);
        }catch(\Exception $e){
            return response()->json([
                "error" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    public function logout(Request $request){
        $request->user()->delete();
        return response()->json([
            "status" => "loged out",
            "statuscode" => 200
        ], 200);
    }
}
