<?php

namespace App\Http\Controllers\ChatBot;

use App\Http\Controllers\Controller;
use App\Models\ActivePlansModel;
use App\Models\PlansModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\HistoryModel;
use App\Models\ChatInfoModel;
use Illuminate\Support\Facades\DB;

require_once __DIR__ . "/../jdf/jdf.php"; //TO USE JALALI CAL

class ChatBotController extends Controller
{
    public string $token = "aa-5E9aRVIcUppGPRNRcfjMhjb0lgVzUzWkNG4U9IlARQ6FTSc4";
    public string $url = "https://api.avalapis.ir/v1/chat/completions";
    public string $modelURL = "https://api.avalai.ir/public/models";
    public string $imageGenerationURL = "https://api.avalai.ir/v1/images/generations";



    //#####################################################################################################
    //#####################################################################################################
    //################################# MAIN METHOD TO PROCCESS USER REQUESTS(PROMPTS)#####################
    //################################# CAN GENERATE TEXT, PDF AND IMAGE OCR ##############################
    //#####################################################################################################
    //#####################################################################################################

    public function sendMessage(Request $request)
    {
        try {
            $date = jdate("Y/m/d");
            $time = jdate("H:i:s");

            // Step 1: Check if the request has a file (PDF or Image)
            if ($request->hasFile('file')) {
                $mimeType = $request->file('file')->getMimeType();

                // Case 1: Process PDF
                if ($mimeType === 'application/pdf') {
                    return $this->pdfProccess(
                        request: $request,
                        date: $date,
                        time: $time
                    );
                }
                // Case 2: Process Image (Non-PDF)
                else {
                    return $this->imageProccess(
                        request: $request,
                        username: $request->username,
                        msg_id: $request->msg_id,
                        prompt: $request->prompt,
                        chat_id: $request->chat_id,
                        date: $date,
                        time: $time
                    );
                }
            }

            // Step 2: No file? Check if it's an image generation request
            $shouldGenerateImage = $this->shouldGenerateImage($request->prompt);

            if ($shouldGenerateImage) {
                $imageResponse = $this->generateImage($request->prompt, $request->username);

                $this->createData(
                    username: $request->username,
                    msg_id: $request->msg_id,
                    prompt: $request->prompt,
                    chat_id: $request->chat_id,
                    answer: "[DALL-E Image Generated: " . ($imageResponse['data'][0]['url'] ?? "No URL") . "]",
                    date: $date,
                    time: $time,
                );

                return response()->json([
                    "image_url" => $imageResponse['data'][0]['url'] ?? "# ⚠️ اتمام اشتراک\n\n**کاربر گرامی،**\n\nاشتراک شما به پایان رسیده است. برای ادامه استفاده از سرویس چت بات، لطفاً یکی از پلن‌های اشتراکی زیر را انتخاب و خریداری نمایید.\n\n## 📦 پلن‌های ترکیبی:\n- اقتصادی**\n- **پایه**\n- **پیشرفته**\n\n## 📦 پلن‌های تکی:\n- **متنی - فقط دسترسی به قابلیت‌های متنی\n- عکس - فقط دسترسی به پردازش تصویر\n- پردازش فایل - فقط دسترسی به آنالیز فایل‌ها\n\n## 🛒 اقدام برای تمدید:\n✅ [خرید اشتراک جدید](/subscription)\n\nبا تشکر از همراهی شما 🙏",
                    "is_image" => true,
                    "statuscode" => 404
                ], 404);
            }

            // Step 3: Default to GPT-4o text response
            $chatData = ChatInfoModel::with(['chat_history' => function ($query) {
                $query->latest()->take(4);
            }])
                ->where('username', $request->username)
                ->where('chat_id', $request->chat_id)
                ->first();

            $messages = [
                ["role" => "system", "content" => "You are a helpful assistant."],
                ["role" => "system", "content" => "You are Dania chatbot, created in Qom Azad University, AI College"]
            ];

            if ($chatData && $chatData->chat_history) {
                foreach ($chatData->chat_history->sortBy('id') as $chat) {
                    $messages[] = [
                        "role" => $chat->role,
                        "content" => $chat->prompt
                    ];
                }
            }

            $messages[] = ["role" => "user", "content" => $request->prompt];

            $text = ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->first()->text;

            if ($text != "0") {
                $textResponse = $this->sendHttpPostRequest(
                    url: $this->url,
                    model: "deepseek-v3-0324",
                    messages: $messages
                );
                if ($textResponse->status() == 200) {

                    ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->first()->update([
                        "text" => (int)$text - 1
                    ]);

                    $answer = $textResponse->json()['choices'][0]['message']['content'];

                    $this->createData(
                        username: $request->username,
                        msg_id: $request->msg_id,
                        prompt: $request->prompt,
                        chat_id: $request->chat_id,
                        answer: $answer,
                        date: $date,
                        time: $time,
                    );
                }
                return response()->json([
                    "text_response" => $textResponse->json(),
                    "is_image" => false,
                ]);
            }
            ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->limit(1)->update([
                "status" => "expired",
                "exp_date" => jdate("Y/m/d"),
                "exp_time" => jdate("H:i:s")
            ]);
            return response()->json([
                "msg" => "# ⚠️ اتمام اشتراک\n\n**کاربر گرامی،**\n\nاشتراک شما به پایان رسیده است. برای ادامه استفاده از سرویس چت بات، لطفاً یکی از پلن‌های اشتراکی زیر را انتخاب و خریداری نمایید.\n\n## 📦 پلن‌های ترکیبی:\n- اقتصادی**\n- **پایه**\n- **پیشرفته**\n\n## 📦 پلن‌های تکی:\n- **متنی - فقط دسترسی به قابلیت‌های متنی\n- عکس - فقط دسترسی به پردازش تصویر\n- پردازش فایل - فقط دسترسی به آنالیز فایل‌ها\n\n## 🛒 اقدام برای تمدید:\n✅ [خرید اشتراک جدید](/subscription)\n\nبا تشکر از همراهی شما 🙏",
                "statuscode" => 404
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                "error" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }



    //#####################################################################################################
    //#####################################################################################################
    //################################# CAN GET AVAILABLE MODELS AND RETURNS THEM #########################
    //#####################################################################################################
    //#####################################################################################################
    public function getModels()
    {
        try {
            $response = Http::withHeaders([
                "Content-Type" => "application/json",
                "Authorization" => "Bearer " . $this->token
            ])->get($this->modelURL);

            return $response->json();
        } catch (\Exception $e) {
            return response()->json([
                "error" => $e->getMessage(),
                "statuscode" => "500"
            ]);
        }
    }


    public function getActivePlans(Request $request)
    {
        $data = ActivePlansModel::where("username", $request->username)->get();
        return response()->json([
            "data" => $data,
            "statuscode" => 200
        ], 200);
    }


    public function getPlans()
    {
        $data = PlansModel::all();

        return response()->json([
            "data" => $data,
            "statuscode" => 200
        ], 200);
    }


    //#####################################################################################################
    //#####################################################################################################
    //################################# CAN GENERATE IMAGES BY PROVIDED USER PROMPT #######################
    //#####################################################################################################
    //#####################################################################################################


    function shouldGenerateImage($prompt)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type' => 'application/json',
        ])->post($this->url, [
            'model' => 'deepseek-v3-0324',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Determine if the user wants to generate an image. Respond with only "YES" or "NO". Consider phrases like "generate an image", "draw a picture", "create a visual", etc.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => 2,
            'temperature' => 0,
        ]);

        $answer = trim($response->json('choices.0.message.content'));
        return strtoupper($answer) === 'YES';
    }


    public function generateImage(string $prompt, $phone_no)
    {
        try {
            // Check if the prompt should generate an image
            $refinedPrompt = $this->shouldGenerateImage($prompt);
            $generate = ActivePlansModel::where("username", $phone_no)->orderBy("id", "desc")->first()->generate;

            if ($refinedPrompt) {
                if ($generate != "0") {
                    $response = Http::withHeaders([
                        "Content-Type" => "application/json",
                        "Authorization" => "Bearer " . $this->token
                    ])->post($this->imageGenerationURL, [
                        "model" => "dall-e-3",
                        "prompt" => $prompt
                    ]);

                    if ($response->status() == 200) {
                        ActivePlansModel::where("username", $phone_no)->orderBy("id", "desc")->first()->update([
                            "generate" => (int)$generate - 1
                        ]);
                    }
                    return $response->json();
                }
                ActivePlansModel::where("username", $phone_no)->orderBy("id", "desc")->limit(1)->update([
                    "status" => "expired",
                    "exp_date" => jdate("Y/m/d"),
                    "exp_time" => jdate("H:i:s")
                ]);
                return response()->json([
                    "msg" => "# ⚠️ اتمام اشتراک\n\n**کاربر گرامی،**\n\nاشتراک شما به پایان رسیده است. برای ادامه استفاده از سرویس چت بات، لطفاً یکی از پلن‌های اشتراکی زیر را انتخاب و خریداری نمایید.\n\n## 📦 پلن‌های ترکیبی:\n- اقتصادی**\n- **پایه**\n- **پیشرفته**\n\n## 📦 پلن‌های تکی:\n- **متنی - فقط دسترسی به قابلیت‌های متنی\n- عکس - فقط دسترسی به پردازش تصویر\n- پردازش فایل - فقط دسترسی به آنالیز فایل‌ها\n\n## 🛒 اقدام برای تمدید:\n✅ [خرید اشتراک جدید](/subscription)\n\nبا تشکر از همراهی شما 🙏",
                    "statuscode" => 404
                ], 404);
            }
        } catch (\Exception $e) {
            return response()->json([
                "error" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }

    //#####################################################################################################
    //#####################################################################################################
    //################################# CAN FETCH CHAT HISTORY BASED ON SPECIFIC DATA STRUCTURE ###########
    //#####################################################################################################
    //#####################################################################################################
    public function getHistory(Request $request)
    {
        try {
            $chats = ChatInfoModel::with(["chat_history"])
                ->where("username", $request->username)
                ->get();

            if ($chats->isEmpty()) {
                return response()->json([
                    "msg" => "not found",
                    "statuscode" => 404
                ], 404);
            }

            $result = [];

            foreach ($chats as $chat) {
                $groupedMessages = [];

                // Group messages by msg_id
                foreach ($chat->chat_history as $item) {
                    if (!isset($groupedMessages[$item->msg_id])) {
                        $groupedMessages[$item->msg_id] = [
                            'msg_id' => $item->msg_id,
                            'question' => null,
                            'answer' => null,
                            'itis' => true
                        ];
                    }

                    if ($item->role === 'user') {
                        $groupedMessages[$item->msg_id]['question'] = $item->prompt;
                    } elseif ($item->role === 'assistant') {
                        $groupedMessages[$item->msg_id]['answer'] = $item->prompt;
                    }
                }

                $result[] = [
                    'chat_id' => $chat->id,
                    'title' => $chat->title ?? '', // Default empty string if null
                    'createdAt' => $item['created_at'],
                    'dialogue' => array_values($groupedMessages)
                ];
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                "err" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ], 500);
        }
    }



    //#####################################################################################################
    //#####################################################################################################
    //################################# CAN SEND HTTPS REQUESTS ###########################################
    //#####################################################################################################
    //#####################################################################################################
    public function sendHttpPostRequest(string $url, string $model, array $messages)
    {
        try {
            $result = Http::withHeaders([
                "Content-Type" => "application/json",
                "Authorization" => "Bearer " . $this->token
            ])->post($url, [
                "model" => $model,
                "messages" => $messages
            ]);

            return $result;
        } catch (\Exception $e) {
            return response()->json([
                "error" => $e->getMessage() . " at line " . $e->getLine(),
                "statuscode" => 500
            ]);
        }
    }



    //#####################################################################################################
    //#####################################################################################################
    //################################# PROVIDES IMAGE OCR #################################### ###########
    //#####################################################################################################
    //#####################################################################################################
    public function imageProccess(Request $request, string $username, string $msg_id, string $prompt, string $chat_id, string $date, string $time)
    {
        /**
         * TO PROCCESS IMAGE OCR -- ANY MIME TYPES
         */

        $ocr = ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->first()->ocr;

        if ($ocr != "0") {
            $ai_generated = Http::withHeaders([
                "Content-Type" => "application/json",
                "Authorization" => "Bearer " . $this->token
            ])->post($this->url, [
                "model" => "gpt-4o",
                "messages" => [
                    [
                        "role" => "user",
                        "content" => [
                            ["type" => "text", "text" => "این تصویر در مورد چیست به طور دقیق برام تحلیل کن"],
                            ["type" => "text", "text" => $request->prompt],
                            [
                                "type" => "image_url",
                                "image_url" => [
                                    "url" => "data:" . $request->file('file')->getMimeType() . ";base64," . base64_encode(file_get_contents($request->file->path()))
                                ],
                                "detail" => "low"
                            ]
                        ]
                    ]
                ]
            ]);

            if ($ai_generated->status() == 200) {
                ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->first()->update([
                    "ocr" => (int)$ocr - 1
                ]);

                // to store history in database
                $this->createData(
                    username: $request->username,
                    msg_id: $request->msg_id,
                    prompt: $request->prompt,
                    chat_id: $request->chat_id,
                    answer: $ai_generated->json()['choices'][0]['message']['content'],
                    date: jdate("Y/m/d"),
                    time: jdate("H:i:s"),
                );
            }

            return $ai_generated->json();
        }
        ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->limit(1)->update([
            "status" => "expired",
            "exp_date" => jdate("Y/m/d"),
            "exp_time" => jdate("H:i:s")
        ]);
        return response()->json([
            "msg" => "# ⚠️ اتمام اشتراک\n\n**کاربر گرامی،**\n\nاشتراک شما به پایان رسیده است. برای ادامه استفاده از سرویس چت بات، لطفاً یکی از پلن‌های اشتراکی زیر را انتخاب و خریداری نمایید.\n\n## 📦 پلن‌های ترکیبی:\n- اقتصادی**\n- **پایه**\n- **پیشرفته**\n\n## 📦 پلن‌های تکی:\n- **متنی - فقط دسترسی به قابلیت‌های متنی\n- عکس - فقط دسترسی به پردازش تصویر\n- پردازش فایل - فقط دسترسی به آنالیز فایل‌ها\n\n## 🛒 اقدام برای تمدید:\n✅ [خرید اشتراک جدید](/subscription)\n\nبا تشکر از همراهی شما 🙏",
            "statuscode" => 404
        ], 404);
    }



    //#####################################################################################################
    //#####################################################################################################
    //################################# PROVIDES PDF OCR #################################### ###########
    //#####################################################################################################
    //#####################################################################################################
    public function pdfProccess(Request $request, string $date, string $time)
    {
        //file proccessing - only pdf
        // Get the file content and encode to Base64
        $fileContent = file_get_contents($request->file('file')->path());
        $base64Content = base64_encode($fileContent);
        $ocr = ActivePlansModel::where("username", $request->phone_no)->orderBy("id", "desc")->first()->ocr;

        //send request to API and get Response
        if ($ocr != "0") {
            $ai_generated = $this->sendHttpPostRequest(
                url: $this->url,
                model: "anthropic.claude-3-5-haiku-20241022-v1:0",
                messages: [ // Wrap in an array
                    [
                        "role" => "user",
                        "content" => [
                            ["type" => "text", "text" => "این سند در مورد چیست به طور دقیق برام تحلیل کن"],
                            ["type" => "text", "text" => $request->prompt],
                            [
                                "type" => "file",
                                "file" => [
                                    "file_data" => "data:application/pdf;base64," . $base64Content
                                ]
                            ]
                        ]
                    ]
                ]
            );

            if ($ai_generated->status() == 200) {

                ActivePlansModel::where("username", $request->phone_no)->orderBy("id", "desc")->first()->update([
                    "ocr" => (int)$ocr - 1
                ]);

                // to store history in database
                $this->createData(
                    username: $request->username,
                    msg_id: $request->msg_id,
                    prompt: $request->prompt,
                    chat_id: $request->chat_id,
                    answer: $ai_generated->json()['choices'][0]['message']['content'],
                    date: jdate("Y/m/d"),
                    time: jdate("H:i:s"),
                );
            }

            return $ai_generated->json();
        }
        ActivePlansModel::where("username", $request->username)->orderBy("id", "desc")->limit(1)->update([
            "status" => "expired",
            "exp_date" => jdate("Y/m/d"),
            "exp_time" => jdate("H:i:s")
        ]);
        return response()->json([
            "msg" => "# ⚠️ اتمام اشتراک\n\n**کاربر گرامی،**\n\nاشتراک شما به پایان رسیده است. برای ادامه استفاده از سرویس چت بات، لطفاً یکی از پلن‌های اشتراکی زیر را انتخاب و خریداری نمایید.\n\n## 📦 پلن‌های ترکیبی:\n- اقتصادی**\n- **پایه**\n- **پیشرفته**\n\n## 📦 پلن‌های تکی:\n- **متنی - فقط دسترسی به قابلیت‌های متنی\n- عکس - فقط دسترسی به پردازش تصویر\n- پردازش فایل - فقط دسترسی به آنالیز فایل‌ها\n\n## 🛒 اقدام برای تمدید:\n✅ [خرید اشتراک جدید](/subscription)\n\nبا تشکر از همراهی شما 🙏",
            "statuscode" => 404
        ], 404);
    }



    //#####################################################################################################
    //#####################################################################################################
    //################################# INSERTING DATA BY USIGN TRANSACTOIN ###############################
    //#####################################################################################################
    //#####################################################################################################
    public function createData(string $username, string $msg_id, string $prompt, string $chat_id, string $answer, string $date, string $time)
    {
        /**
         * TO STORE DATA IN DATABASE, STORE CHAT HISTORY
         */
        try {
            DB::beginTransaction();

            //inserting user question (prompt)
            HistoryModel::create([
                "username" => $username,
                "msg_id" => $msg_id,
                "role" => "user",
                "prompt" => $prompt,
                "chat_id" => $chat_id,
                "date" => $date,
                "time" => $time
            ]);

            //inserting model answer(assistant)
            HistoryModel::create([
                "username" => $username,
                "msg_id" => $msg_id,
                "role" => "assistant",
                "prompt" => $answer,
                "chat_id" => $chat_id,
                "date" => $date,
                "time" => $time
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            return false;
        }
    }

    public function base64($file)
    {
        //GENERATING BASE64 ENCODED IMAGE
        return file_get_contents($file->path());
    }
}
