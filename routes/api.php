<?php

use App\Http\Controllers\TodoController;
use App\Http\Middleware\CheckToken;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;

use function Symfony\Component\Clock\now;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


// authentication

Route::post("/auth/signup" , function(Request $request){

    $validatedBody = $request->validate([
        'email' => 'required|string|email',
        'password' => 'required|string'
    ]);

    $user = User::where('email' , $validatedBody['email'])->first();

    if($user){
        return response()->json([
            'success' => false,
            'message' => "Account already exist"
        ] , 400);
    }

    $hashedPassword = Hash::make($validatedBody['password']);

    $user = User::create([
        "email" => $validatedBody['email'],
        "password" => $hashedPassword
    ]);



    return response()->json([
        'success' => true,
         'message' => "Account Created!!"
    ] , 200);
});


Route::post("/auth/login/" , function(Request $request){


    $validatedBody = $request->validate([
        'email' => 'required|string|email',
        'password' => 'required|string'
    ]);

    $user = User::where('email' , $validatedBody['email'])->first();

     if(!$user){
        return response()->json([
            'success' => false,
            'message' => "Invalid email or password"
        ] , 400);
    }

    $checkPasswordHash = Hash::check($validatedBody['password'] , $user->password);

    if(!$checkPasswordHash){

        return response()->json([
            'success' => false,
            'message' => "Invalid email or password"
        ] , 400);

    }

$accessToken = $user->createToken(
    "accessToken",
    ["access"],
    Carbon::now()->addMinutes(1)
)->plainTextToken;

$refreshToken = $user->createToken(
    "refreshToken",
    ["refresh"],
   Carbon::now()->addMinutes(5)
)->plainTextToken;

// $cookie = cookie("refresh_token" , $refreshToken , 1440 , null , null , true , true , false , 'Lax');

return response()->json(['access_token' => $accessToken , 'refresh_token' => $refreshToken,"success" => true , "message" => "Login SuccessFull!!"]);


});

Route::post("/auth/refresh" , function(Request $request){

    $token = $request->input('refreshToken');
    if(!$token){
        return response()->json([
            'success' => false,
            'message' => 'Missing refresh Token',

        ] , 401);
    }

    $refreshToken = PersonalAccessToken::findToken($token);

    if( !$refreshToken || $refreshToken->expires_at->isPast()){
        return response()->json([
            "success" => false,
            "message" => "Token is invalid or expired"
        ] , 401);
    }

    $user = $refreshToken->tokenable;

    $accessToken = $user->createToken("access_token" , ["*"] ,  Carbon::now()->addMinutes(1))->plainTextToken;

    $refreshToken->delete();

    $newRefreshToken = $user->createToken('refresh_token', ['*'], Carbon::now()->addMinutes(5))->plainTextToken;

    return response()->json([
        'success' => true,
        'access_token' => $accessToken,
    ])->withCookie(cookie(
        'refresh_token',
        $newRefreshToken,
        60 * 24 * 7, // 1 week
        null,
        null,
        true, // Secure
        true  // HttpOnly
    ));

});
// todos
Route::controller(TodoController::class)->group(function(){
    Route::get("/todos" , 'index')->middleware('auth:sanctum');
    Route::get("/todos/{id}" , 'show');
    Route::post("/todos" , 'store')->middleware('auth:sanctum');
    Route::put("/todos/{id}" , 'update');
    Route::delete("/todos/{id}" , 'delete');
});
