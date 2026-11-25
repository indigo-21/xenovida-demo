<?php

namespace App\Services;

use App\Models\Profilee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileeServices
{
    public function formRule($id = false)
    {
        return [
            'firstname' => ['required', 'string', 'min:2', 'max:900'],
            'lastname' => ['required', 'string', 'min:2', 'max:900'],
            'email' => ['required', 'string', 'email', 'min:2', 'max:900', Rule::unique('profilees')->ignore($id ? $id : '')],
            'dob' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'postcode' => ['required', 'string', 'min:2', 'max:900'],
            'mobile' => ['required', 'string', 'min:2', 'max:900'],
        ];
    }

    public function upsert(Request $request, $id = false)
    {
        $request->validate($this->formRule($id));

        $profilee = ! $id ? new Profilee : Profilee::findOrFail($id);

        $profilee->firstname = $request->firstname;
        $profilee->lastname = $request->lastname;
        $profilee->email = $request->email;
        $profilee->dob = $request->dob;
        $profilee->gender = $request->gender;
        $profilee->postcode = $request->postcode;
        $profilee->mobile = $request->mobile;

        $profilee->{! $id ? 'created_by' : 'updated_by'} = Auth::id();

        $result = $profilee->save();

        return ['success' => $result, 'profilee' => $profilee];
    }
}
