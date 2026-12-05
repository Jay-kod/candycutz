<?php

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBulkServicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->user()?->role;
        $role = $role instanceof \BackedEnum ? $role->value : $role;

        return in_array($role, ['admin', 'super_admin'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'services' => ['required', 'array', 'min:1', 'max:100'],
            'services.*.name' => ['required', 'string', 'max:255'],
            'services.*.category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'services.*.description' => ['nullable', 'string', 'max:5000'],
            'services.*.price' => ['required', 'integer', 'min:0'],
            'services.*.duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'services.*.is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $seenNames = [];
                foreach ($this->input('services', []) as $index => $service) {
                    $name = trim($service['name']);
                    $normalizedName = mb_strtolower($name);

                    if (isset($seenNames[$normalizedName])) {
                        $validator->errors()->add(
                            "services.{$index}.name",
                            "The service name \"{$name}\" appears more than once in this import."
                        );
                        $validator->errors()->add(
                            "services.{$seenNames[$normalizedName]}.name",
                            "The service name \"{$name}\" appears more than once in this import."
                        );
                    } else {
                        $seenNames[$normalizedName] = $index;
                    }

                    $alreadyExists = Service::query()
                        ->whereRaw('LOWER(name) = ?', [$normalizedName])
                        ->exists();
                    if ($alreadyExists) {
                        $validator->errors()->add(
                            "services.{$index}.name",
                            "A service named \"{$name}\" already exists."
                        );
                    }
                }
            },
        ];
    }
}
