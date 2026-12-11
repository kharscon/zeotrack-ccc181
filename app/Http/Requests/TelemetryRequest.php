<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TelemetryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'zeolite_module_id' => [
                'required',
                'integer',
                'exists:zeolite_modules,id'
            ],

            'simulation_run_id' => [
                'nullable',
                'integer',
                'exists:simulation_runs,id'
            ],

            'inlet_co2_raw' => 'required|numeric|gt:0|max:40000',
            'outlet_co2_raw' => 'required|numeric|min:0|max:40000',

            'inlet_temperature_c' => 'required|numeric|between:-40,85',
            'outlet_temperature_c' => 'required|numeric|between:-40,85',

            'inlet_humidity_rh' => 'required|numeric|between:0,100',
            'outlet_humidity_rh' => 'required|numeric|between:0,100',

            'inlet_pm1_0' => 'required|numeric|between:0,10000',
            'inlet_pm2_5' => 'required|numeric|between:0,10000',
            'inlet_pm10' => 'required|numeric|between:0,10000',

            'outlet_pm1_0' => 'required|numeric|between:0,10000',
            'outlet_pm2_5' => 'required|numeric|between:0,10000',
            'outlet_pm10' => 'required|numeric|between:0,10000',

            'mass_g' => 'required|numeric|between:0,5000',

            'is_simulated' => 'required|boolean',
        ];
    }
}