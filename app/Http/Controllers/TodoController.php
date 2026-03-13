<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TodoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        //
        $userId = $request->user()->id;

        return Todo::where('userId' , $userId)->get();
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validatedResponse = $request->validate([
            'title' => 'required|string',
            'completed' => 'sometimes|boolean',
        ]);

        $validatedResponse['completed'] = $request->boolean('completed');

        $todo = Todo::create([
            'title' => $validatedResponse['title'],
            'completed' => $validatedResponse['completed'],
            'userId' => $request->user()->id
        ]);

        return $todo;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        return Todo::where('id' , $id)->first();
    }



    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //

         $validatedResponse = $request->validate([
            'title' => 'required|string',
            'completed' => 'boolean|nullable'
        ]);

        return Todo::where("id" , $id)->update([
            'title' => $validatedResponse['title'],
            'completed' => $validatedResponse['completed']
        ]);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
        return Todo::where('id' , $id)->delete();
    }
}
